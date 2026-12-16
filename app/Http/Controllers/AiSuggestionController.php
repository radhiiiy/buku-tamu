<?php

namespace App\Http\Controllers;

use App\Models\Host;
use App\Services\BookingService;
use App\Services\VisitSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiSuggestionController extends Controller
{
    /** Saran tujuan + penanggung jawab dari cerita bebas tamu (formulir buku tamu & booking). */
    public function suggest(Request $request, VisitSuggestionService $suggestions, BookingService $bookings): JsonResponse
    {
        abort_unless(config('ai.features.suggest'), 404);

        $data = $request->validate([
            'text' => ['required', 'string', 'min:4', 'max:300'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
        ], [
            'text.required' => __('public.ai.err_empty'),
            'text.min' => __('public.ai.err_empty'),
            'text.max' => __('public.ai.err_empty'),
        ]);

        // Pada booking, penanggung jawab yang jadwalnya bentrok tidak boleh disarankan.
        $busy = [];
        if (filled($data['date'] ?? null) && filled($data['time'] ?? null)) {
            $start = $bookings->startsAt($data['date'], $data['time']);
            $busy = $start ? $bookings->busyHostIds($start) : [];
        }

        $hosts = Host::query()->where('is_active', true)->whereNotIn('id', $busy)->orderBy('name')->get();
        $result = $suggestions->suggest($data['text'], $hosts);
        $host = $hosts->firstWhere('id', $result['host_id']);

        return response()->json([
            'purpose' => $result['purpose'],
            'host_id' => $host?->id,
            'host_label' => $host?->label,
            'reason' => $result['reason'],
            'source' => $result['source'],
        ]);
    }
}
