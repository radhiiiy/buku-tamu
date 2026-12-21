<?php

namespace App\Http\Controllers;

use App\Services\AiService;
use App\Services\DataAssistantService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantController extends Controller
{
    /** Tanya data dengan bahasa biasa. Pertanyaan lewat query string (?q=) agar bisa dibagikan. */
    public function index(Request $request, DataAssistantService $assistant, AiService $ai): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:300']]);
        $q = $this->queryString($request, 'q');

        return view('assistant.index', [
            'q' => $q,
            'result' => $q !== '' ? $assistant->ask($q) : null,
            'aiEnabled' => $ai->enabled(),
            'aiModel' => $ai->model(),
            'examples' => [
                'Berapa tamu hari ini?',
                'Siapa penanggung jawab yang paling sering dikunjungi bulan lalu?',
                'Jam berapa biasanya paling ramai 30 hari terakhir?',
                'Rata-rata durasi kunjungan minggu ini',
                'Daftar booking minggu depan',
                'Tamu per instansi bulan ini, 10 teratas',
                'Surat masuk yang belum diserahkan',
                'Dokumen per jenis bulan ini',
            ],
        ]);
    }
}
