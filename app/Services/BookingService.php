<?php

namespace App\Services;

use App\Mail\BookingMail;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Host;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

class BookingService
{
    public function __construct(private WhatsAppService $whatsapp, private VisitService $visits, private WhatsAppComposer $composer) {}

    // ── Aturan jadwal ─────────────────────────────────────────────────────

    public function slots(): array
    {
        return array_values(config('visitor.booking.slots'));
    }

    public function minDate(): Carbon
    {
        return today()->addDays((int) config('visitor.booking.lead_days'));
    }

    public function maxDate(): Carbon
    {
        return today()->addDays((int) config('visitor.booking.max_days'));
    }

    public function isBookableDate(Carbon $date): bool
    {
        $d = $date->copy()->startOfDay();

        return $d->gte($this->minDate()) && $d->lte($this->maxDate())
            && in_array($d->dayOfWeekIso, config('visitor.booking.open_weekdays'), true);
    }

    /** Tanggal Y-m-d + jam H:i yang valid jadi waktu mulai; null bila tidak valid. */
    public function startsAt(?string $date, ?string $time): ?Carbon
    {
        if (! is_string($date) || ! is_string($time) || ! in_array($time, $this->slots(), true)) {
            return null;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        try {
            $d = Carbon::createFromFormat('!Y-m-d', $date);
        } catch (Throwable) {
            return null;
        }
        if (! $d || $d->format('Y-m-d') !== $date || ! $this->isBookableDate($d)) {
            return null;
        }

        return $d->setTimeFromTimeString($time);
    }

    public function endsAt(Carbon $start): Carbon
    {
        return $start->copy()->addMinutes((int) config('visitor.booking.duration_minutes'));
    }

    /** ID penanggung jawab yang jadwalnya bentrok dengan jam ini. */
    public function busyHostIds(Carbon $start): array
    {
        $end = $this->endsAt($start);

        return Booking::query()->active()
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->pluck('host_id')->unique()->values()->all();
    }

    /** Ketersediaan tiap jam pada satu tanggal: tersedia bila masih ada penanggung jawab aktif yang kosong. */
    public function availability(Carbon $date): array
    {
        $activeHosts = Host::where('is_active', true)->pluck('id')->all();
        $day = $date->copy()->startOfDay();

        return collect($this->slots())->map(function (string $time) use ($day, $activeHosts) {
            $start = $day->copy()->setTimeFromTimeString($time);
            $free = array_diff($activeHosts, $this->busyHostIds($start));

            return [
                'time' => $time,
                'end' => $this->endsAt($start)->format('H:i'),
                'available' => $start->isFuture() && count($free) > 0,
            ];
        })->all();
    }

    // ── Pembuatan & status ────────────────────────────────────────────────

    public function create(array $data): Booking
    {
        $start = $this->startsAt($data['date'] ?? null, $data['time'] ?? null);
        if (! $start) {
            throw new InvalidArgumentException('time');
        }

        [$booking, $staffEmails] = DB::transaction(function () use ($data, $start) {
            // Kunci baris penanggung jawab agar dua booking bersamaan tidak lolos bersama.
            $host = Host::whereKey($data['host_id'])->where('is_active', true)->lockForUpdate()->first();
            if (! $host) {
                throw new InvalidArgumentException('host');
            }
            if (in_array($host->id, $this->busyHostIds($start), true)) {
                throw new InvalidArgumentException('host_busy');
            }

            $now = now();
            $booking = Booking::create([
                'guest_name' => trim($data['guest_name']),
                'guest_phone' => $this->visits->normalizePhone($data['guest_phone']),
                'guest_company' => filled($data['guest_company'] ?? null) ? trim($data['guest_company']) : null,
                'purpose' => $data['purpose'],
                'host_id' => $host->id,
                'notes' => $data['notes'] ?? null,
                'starts_at' => $start,
                'ends_at' => $this->endsAt($start),
                'status' => 'menunggu',
                'consented_at' => $now,
            ]);
            $booking->setRelation('host', $host);

            $emails = $this->notifyStaff(
                $booking, 'booking_new', 'Booking baru menunggu konfirmasi',
                "{$booking->guest_name} booking untuk bertemu {$host->name}.",
                $booking->starts_at->translatedFormat('d M Y').' · '.$booking->time_range,
            );

            return [$booking, $emails];
        });

        $this->afterResponse(function () use ($booking, $staffEmails) {
            $line = "{$booking->guest_name} membuat booking kunjungan ({$booking->purpose}).";
            if (filled($booking->host->email)) {
                $this->send($booking->host->email, $booking, 'Ada booking kunjungan untuk Anda', $line);
            }
            $this->whatsapp->send($booking->host->phone, $this->hostMessage($booking, 'Ada booking kunjungan untuk Anda'));
            foreach ($staffEmails as $email) {
                if (strcasecmp($email, (string) $booking->host->email) !== 0) {
                    $this->send($email, $booking, 'Booking baru menunggu konfirmasi', $line);
                }
            }
        });

        return $booking;
    }

    public function confirm(Booking $booking, User $by): Booking
    {
        return DB::transaction(function () use ($booking, $by) {
            $this->transition($booking, ['menunggu'], ['status' => 'terkonfirmasi', 'confirmed_at' => now(), 'confirmed_by' => $by->id], 'Hanya booking berstatus Menunggu yang dapat dikonfirmasi.');
            $this->notifyStaff($booking, 'booking_confirmed', 'Booking dikonfirmasi', "Booking {$booking->guest_name} ({$booking->code}) dikonfirmasi.", "Oleh {$by->name} · ".$booking->starts_at->translatedFormat('d M Y').' · '.$booking->time_range);
            $this->tellGuest($booking, "Booking kunjungan Anda ({$booking->code}) *dikonfirmasi* untuk {$booking->starts_at->translatedFormat('l, d F Y')}, {$booking->time_range}. Mohon datang 10 menit lebih awal dan tunjukkan kode booking kepada resepsionis.", 'confirmed');

            return $booking;
        });
    }

    public function reject(Booking $booking, User $by): Booking
    {
        return DB::transaction(function () use ($booking, $by) {
            $this->transition($booking, ['menunggu'], ['status' => 'ditolak', 'confirmed_by' => $by->id], 'Hanya booking berstatus Menunggu yang dapat ditolak.');
            $this->notifyStaff($booking, 'booking_rejected', 'Booking ditolak', "Booking {$booking->guest_name} ({$booking->code}) ditolak.", "Oleh {$by->name}");
            $this->tellGuest($booking, "Mohon maaf, booking kunjungan Anda ({$booking->code}) tidak dapat kami setujui. Silakan hubungi resepsionis atau pilih jadwal lain.", 'rejected');

            return $booking;
        });
    }

    public function cancel(Booking $booking, User $by): Booking
    {
        return DB::transaction(function () use ($booking, $by) {
            $this->transition($booking, Booking::ACTIVE, ['status' => 'dibatalkan'], 'Hanya booking yang masih aktif yang dapat dibatalkan.');
            $this->notifyStaff($booking, 'booking_cancelled', 'Booking dibatalkan', "Booking {$booking->guest_name} ({$booking->code}) dibatalkan.", "Oleh {$by->name}");
            $this->tellGuest($booking, "Booking kunjungan Anda ({$booking->code}) telah dibatalkan. Silakan hubungi resepsionis bila ini tidak sesuai.", 'cancelled');

            return $booking;
        });
    }

    /** Tamu tiba: ubah booking terkonfirmasi menjadi kunjungan berstatus Berkunjung. */
    public function checkIn(Booking $booking, User $by): Visit
    {
        return DB::transaction(function () use ($booking, $by) {
            if (! $booking->starts_at->isToday()) {
                throw new InvalidArgumentException('Check-in booking hanya bisa dilakukan pada hari jadwalnya ('.$booking->starts_at->translatedFormat('d M Y').').');
            }
            $this->transition($booking, ['terkonfirmasi'], ['status' => 'hadir'], 'Hanya booking yang sudah dikonfirmasi yang dapat di-check-in.');

            $now = now();
            $visit = Visit::create([
                'guest_name' => $booking->guest_name,
                'guest_phone' => $booking->guest_phone,
                'guest_company' => $booking->guest_company,
                'purpose' => $booking->purpose,
                'host_id' => $booking->host_id,
                'notes' => $booking->notes,
                'status' => 'berkunjung',
                'source' => 'booking',
                'arrived_at' => $now,
                'confirmed_at' => $now,
                'confirmed_by' => $by->id,
                'consented_at' => $booking->consented_at ?? $now,
                'created_by' => $by->id,
            ]);
            Booking::whereKey($booking->id)->update(['visit_id' => $visit->id]);
            $booking->visit_id = $visit->id;

            $visit->events()->createMany([
                ['title' => 'Data kunjungan diterima', 'description' => "Dari booking {$booking->code} ({$booking->starts_at->translatedFormat('d M Y')}, {$booking->time_range}).", 'created_at' => $now],
                ['title' => 'Kedatangan dikonfirmasi', 'description' => "Tamu booking di-check-in oleh {$by->name}.", 'created_at' => $now],
            ]);
            $visit->load('host');
            $this->visits->notifyStaff($visit, 'visit_confirmed', 'Tamu booking telah tiba', "{$visit->guest_name} sudah dapat menemui {$visit->host->name}.", "Booking {$booking->code} · di-check-in oleh {$by->name}");
            $this->whatsapp->send($visit->host->phone, $this->visits->waMessage($visit, 'Tamu booking Anda sudah tiba'));

            return $visit;
        });
    }

    // ── Internal ──────────────────────────────────────────────────────────

    /** Pindah status secara atomik: UPDATE hanya berhasil bila status masih salah satu dari $from. */
    private function transition(Booking $booking, array $from, array $attributes, string $message): void
    {
        if (Booking::query()->whereKey($booking->getKey())->whereIn('status', $from)->update($attributes) === 0) {
            throw new InvalidArgumentException($message);
        }
        $booking->refresh()->loadMissing('host');
    }

    private function notifyStaff(Booking $booking, string $type, string $title, string $body, ?string $meta): array
    {
        $now = now();
        $rows = [];
        $emails = [];

        foreach (User::query()->where(fn ($q) => $q->where('branch_id', $booking->branch_id)->orWhere('role', 'superadmin'))->get(['id', 'email', 'prefs']) as $user) {
            if ($user->pref('notify_dashboard')) {
                $rows[] = [
                    'user_id' => $user->id, 'type' => $type, 'title' => $title, 'body' => $body, 'meta' => $meta,
                    'booking_id' => $booking->id, 'created_at' => $now, 'updated_at' => $now,
                ];
            }
            if ($type === 'booking_new' && $user->pref('notify_email') && filled($user->email)) {
                $emails[] = $user->email;
            }
        }
        if ($rows) {
            AppNotification::insert($rows);
        }

        return $emails;
    }

    /**
     * Kirim pesan ke tamu setelah respons terkirim. Bila AI aktif, teks dipersonalisasi
     * (dengan cadangan ke teks asli); AI hanya dipanggil bila pesan benar-benar dikirim
     * lewat WhatsApp, agar jatah gratis tidak terbuang.
     *
     * @param  'confirmed'|'rejected'|'cancelled'  $kind
     */
    private function tellGuest(Booking $booking, string $text, string $kind): void
    {
        $this->afterResponse(function () use ($booking, $text, $kind) {
            $personalize = $this->composer->enabled()
                && ($this->whatsapp->enabled() || config('ai.features.whatsapp_log_preview'));

            if ($personalize) {
                $alternatives = $kind === 'rejected' ? $this->alternativeSlots($booking) : [];
                $text = $this->composer->guestBooking($kind, $booking, $text, $alternatives);
            }

            $this->whatsapp->send($booking->guest_phone, $text."\n\n_".config('app.name').'_');
        });
    }

    /**
     * Jadwal kosong terdekat untuk penanggung jawab yang sama (satu jam pertama per hari).
     *
     * @return array<int, string>
     */
    public function alternativeSlots(Booking $booking, int $limit = 3): array
    {
        $found = [];
        $day = $this->minDate();
        $last = $day->copy()->addDays(14);

        while ($day->lte($last) && count($found) < $limit) {
            if ($this->isBookableDate($day)) {
                foreach ($this->slots() as $time) {
                    $start = $day->copy()->setTimeFromTimeString($time);
                    if ($start->isFuture() && ! in_array($booking->host_id, $this->busyHostIds($start), true)) {
                        $found[] = $start->translatedFormat('l, d F Y').', '.$start->format('H.i').' WIB';
                        break;
                    }
                }
            }
            $day = $day->copy()->addDay();
        }

        return $found;
    }

    private function hostMessage(Booking $booking, string $headline): string
    {
        return implode("\n", array_filter([
            "*{$headline}*", '',
            "Nama: {$booking->guest_name}",
            $booking->guest_company ? "Instansi: {$booking->guest_company}" : null,
            "Tujuan: {$booking->purpose}",
            'Jadwal: '.$booking->starts_at->translatedFormat('l, d F Y').', '.$booking->time_range,
            "Kode: {$booking->code}", '',
            'Resepsionis akan mengonfirmasi jadwal ini.',
            '_'.config('app.name').'_',
        ]));
    }

    private function afterResponse(callable $fn): void
    {
        app()->terminating($fn);
    }

    private function send(string $to, Booking $booking, string $headline, string $line): void
    {
        try {
            Mail::to($to)->send(new BookingMail($booking, $headline, $line));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
