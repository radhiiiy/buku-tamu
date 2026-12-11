<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Host;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;

class BookingController extends Controller
{
    private const TABS = ['mendatang' => 'Mendatang', 'menunggu' => 'Menunggu', 'terkonfirmasi' => 'Terkonfirmasi', 'riwayat' => 'Riwayat'];

    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        $tab = array_key_exists($this->queryString($request, 'tab'), self::TABS) ? $this->queryString($request, 'tab') : 'mendatang';
        $term = $this->queryString($request, 'q');
        $hostParam = $this->queryString($request, 'host');
        $host = ctype_digit($hostParam) ? (int) $hostParam : null;
        $dateRaw = $this->queryString($request, 'date');
        $date = null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateRaw)) {
            $d = Carbon::createFromFormat('!Y-m-d', $dateRaw);
            $date = $d && $d->format('Y-m-d') === $dateRaw ? $d : null;
        }

        $list = Booking::query()->with('host')
            ->search($term)
            ->when($host, fn ($q) => $q->where('host_id', $host))
            ->when($date, fn ($q) => $q->whereBetween('starts_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()]))
            ->when($tab === 'mendatang', fn ($q) => $q->upcoming())
            ->when(in_array($tab, ['menunggu', 'terkonfirmasi'], true), fn ($q) => $q->where('status', $tab)->where('starts_at', '>=', today()))
            ->when($tab === 'riwayat', fn ($q) => $q->where(fn ($w) => $w->whereNotIn('status', Booking::ACTIVE)->orWhere('starts_at', '<', today())))
            ->orderBy('starts_at', $tab === 'riwayat' ? 'desc' : 'asc')->orderBy('id')
            ->paginate((int) config('visitor.per_page'))->withQueryString();

        return view('bookings.index', [
            'list' => $list,
            'tab' => $tab,
            'tabs' => self::TABS,
            'stats' => $this->stats(),
            'term' => $term,
            'date' => $date,
            'hostId' => $host,
            'hosts' => Host::orderBy('name')->get(),
        ]);
    }

    public function show(Booking $booking): View
    {
        return view('bookings.show', ['booking' => $booking->load(['host', 'confirmer', 'visit'])]);
    }

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        return $this->act(fn () => $this->bookings->confirm($booking, $request->user()), "Booking {$booking->guest_name} dikonfirmasi.");
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        return $this->act(fn () => $this->bookings->reject($booking, $request->user()), "Booking {$booking->guest_name} ditolak.");
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        return $this->act(fn () => $this->bookings->cancel($booking, $request->user()), "Booking {$booking->guest_name} dibatalkan.");
    }

    public function checkIn(Request $request, Booking $booking): RedirectResponse
    {
        try {
            $visit = $this->bookings->checkIn($booking, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('visits.show', $visit)->with('success', "{$visit->guest_name} di-check-in dari booking {$booking->code}.");
    }

    /** Ringkasan untuk kartu booking (dasbor & halaman booking). */
    public static function stats(): array
    {
        $by = Booking::query()->upcoming()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return [
            'upcoming' => (int) $by->sum(),
            'pending' => (int) ($by['menunggu'] ?? 0),
            'confirmed' => (int) ($by['terkonfirmasi'] ?? 0),
        ];
    }

    private function act(callable $fn, string $message): RedirectResponse
    {
        try {
            $fn();
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
