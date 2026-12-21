<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Models\Document;
use App\Models\Host;
use App\Services\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $totals = Document::query()->selectRaw('direction, status, count(*) as c')->groupBy('direction', 'status')->get();

        return view('documents.index', [
            'list' => $this->query($filters)->with('host')->paginate((int) config('visitor.per_page'))->withQueryString(),
            'filters' => $filters,
            'stats' => [
                'masuk' => (int) $totals->where('direction', 'masuk')->sum('c'),
                'belumDiserahkan' => (int) $totals->where('status', 'diterima')->sum('c'),
                'keluar' => (int) $totals->where('direction', 'keluar')->sum('c'),
                'belumDikirim' => (int) $totals->where('status', 'diproses')->sum('c'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $direction = $this->queryString($request, 'arah') === 'keluar' ? 'keluar' : 'masuk';

        return $this->form(new Document(['direction' => $direction, 'logged_at' => now()]));
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $document = Document::create([
            ...$data,
            'status' => Document::FLOW[$data['direction']][0],
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('documents.show', $document)->with('success', "Dokumen {$document->code} dicatat.");
    }

    public function show(Document $document): View
    {
        return view('documents.show', ['document' => $document->load(['host', 'creator'])]);
    }

    public function edit(Document $document): View
    {
        return $this->form($document);
    }

    public function update(StoreDocumentRequest $request, Document $document): RedirectResponse
    {
        $document->update($request->validated());

        return redirect()->route('documents.show', $document)->with('success', "Dokumen {$document->code} diperbarui.");
    }

    public function complete(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate(
            ['completed_note' => ['required', 'string', 'max:255']],
            ['completed_note.required' => 'Isi keterangan penyerahan atau pengiriman.'],
        );

        if ($document->isCompleted()) {
            return back()->with('error', 'Dokumen ini sudah ditandai selesai.');
        }

        $document->update([
            'status' => Document::FLOW[$document->direction][1],
            'completed_at' => now(),
            'completed_note' => $data['completed_note'],
        ]);

        return back()->with('success', "Status {$document->code}: {$document->status_label}.");
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $code = $document->code;
        $document->delete();

        return redirect()->route('documents.index')->with('success', "Catatan {$code} dihapus.");
    }

    public function export(Request $request, XlsxWriter $writer): BinaryFileResponse
    {
        $rows = [['Kode', 'Arah', 'Tanggal', 'Jam', 'Jenis', 'Nomor', 'Perihal', 'Pengirim', 'Penerima', 'Penanggung jawab', 'Kurir', 'Status', 'Selesai pada', 'Keterangan selesai', 'Catatan']];
        foreach ($this->query($this->filters($request))->with('host')->lazy() as $d) {
            $rows[] = [
                $d->code, ucfirst($d->direction), $d->logged_at->format('d-m-Y'), $d->logged_at->format('H.i'),
                $d->type, $d->number, $d->subject, $d->sender, $d->recipient, $d->host?->name, $d->courier,
                $d->status_label, $d->completed_at?->format('d-m-Y H.i'), $d->completed_note, $d->notes,
            ];
        }

        $path = tempnam(sys_get_temp_dir(), 'dok');
        $writer->addSheet('Dokumen', $rows, [0 => XlsxWriter::STYLE_HEADER], [11, 9, 12, 7, 20, 20, 36, 24, 24, 20, 16, 22, 18, 28, 30])->save($path);

        return response()->download($path, 'buku-dokumen-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend();
    }

    private function form(Document $document): View
    {
        return view('documents.form', [
            'document' => $document,
            'hosts' => Host::query()
                ->where('is_active', true)
                ->when($document->host_id, fn ($q) => $q->orWhere('id', $document->host_id))
                ->orderBy('name')->get(),
        ]);
    }

    /**
     * @return array{arah: string, status: string, q: string, from: ?Carbon, to: ?Carbon}
     */
    private function filters(Request $request): array
    {
        $direction = $this->queryString($request, 'arah');
        $status = $this->queryString($request, 'status');

        return [
            'arah' => array_key_exists($direction, Document::DIRECTIONS) ? $direction : '',
            'status' => array_key_exists($status, Document::STATUSES) ? $status : '',
            'q' => $this->queryString($request, 'q'),
            'from' => $this->date($this->queryString($request, 'from')),
            'to' => $this->date($this->queryString($request, 'to')),
        ];
    }

    /**
     * @param  array{arah: string, status: string, q: string, from: ?Carbon, to: ?Carbon}  $filters
     */
    private function query(array $filters): Builder
    {
        return Document::query()
            ->search($filters['q'])
            ->when($filters['arah'], fn ($q, $v) => $q->where('direction', $v))
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['from'], fn ($q, $v) => $q->where('logged_at', '>=', $v->copy()->startOfDay()))
            ->when($filters['to'], fn ($q, $v) => $q->where('logged_at', '<=', $v->copy()->endOfDay()))
            ->orderByDesc('logged_at')->orderByDesc('id');
    }

    private function date(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
