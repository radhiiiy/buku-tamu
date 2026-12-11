<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Host;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use InvalidArgumentException;

class PublicBookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /** Langkah 1: pilih tanggal & jam. */
    public function schedule(Request $request): View
    {
        $start = $this->bookings->startsAt($this->queryString($request, 'date'), $this->queryString($request, 'time'));

        return view('booking.schedule', [
            'min' => $this->bookings->minDate()->format('Y-m-d'),
            'max' => $this->bookings->maxDate()->format('Y-m-d'),
            'open' => implode(',', config('visitor.booking.open_weekdays')),
            'date' => $start?->format('Y-m-d'),
            'time' => $start?->format('H:i'),
            'duration' => (int) config('visitor.booking.duration_minutes') / 60,
        ]);
    }

    /** JSON ketersediaan jam untuk satu tanggal. */
    public function slots(Request $request): JsonResponse
    {
        $v = $this->queryString($request, 'date');
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? Carbon::createFromFormat('!Y-m-d', $v) : null;
        if (! $d || $d->format('Y-m-d') !== $v || ! $this->bookings->isBookableDate($d)) {
            return response()->json(['slots' => []], 422);
        }

        return response()->json(['slots' => $this->bookings->availability($d)]);
    }

    /** Langkah 2: data pengunjung. */
    public function details(Request $request): View|RedirectResponse
    {
        $start = $this->bookings->startsAt($this->queryString($request, 'date'), $this->queryString($request, 'time'));
        if (! $start || $start->isPast()) {
            return redirect()->route('public.booking');
        }

        return view('booking.details', [
            'start' => $start,
            'end' => $this->bookings->endsAt($start),
            'hosts' => Host::where('is_active', true)->orderBy('name')->get(),
            'busy' => $this->bookings->busyHostIds($start),
            'purposes' => config('visitor.purposes'),
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $booking = $this->bookings->create($request->validated());
        } catch (InvalidArgumentException $e) {
            // 'host' / 'host_busy' berkaitan dengan pilihan orang; selain itu jadwal.
            [$field, $key] = match ($e->getMessage()) {
                'host' => ['host_id', 'host'],
                'host_busy' => ['host_id', 'host_busy'],
                default => ['time', 'schedule'],
            };

            return back()->withInput()->withErrors([$field => __('public.booking.err.'.$key)]);
        }

        return redirect(URL::temporarySignedRoute('public.booking.done', now()->addHours(12), ['booking' => $booking->id]));
    }

    public function done(Booking $booking): View
    {
        return view('booking.done', ['booking' => $booking->load('host')]);
    }
}
