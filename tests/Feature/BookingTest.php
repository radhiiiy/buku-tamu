<?php

use App\Mail\BookingMail;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Host;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Hari kerja terdekat yang bisa dibooking (H+1 atau lebih, Senin–Jumat). */
function bookableDate(int $skip = 0): Carbon
{
    $d = today()->addDay();
    while ($d->isWeekend()) {
        $d->addDay();
    }
    while ($skip-- > 0) {
        $d->addDay();
        while ($d->isWeekend()) {
            $d->addDay();
        }
    }

    return $d;
}

function bookingPayload(Host $host, array $over = []): array
{
    return array_merge([
        'date' => bookableDate()->format('Y-m-d'), 'time' => '09:00',
        'guest_name' => 'Budi Santoso', 'guest_phone' => '0812 3456 7890', 'guest_company' => 'PT Maju Bersama',
        'purpose' => 'Rapat / pertemuan', 'host_id' => $host->id, 'consent' => '1',
    ], $over);
}

beforeEach(function () {
    Mail::fake();
    $this->host = Host::create(['name' => 'Sari Putri', 'team' => 'Tim Operasional', 'email' => 'sari@example.com', 'phone' => '081234567000']);
    $this->host2 = Host::create(['name' => 'Andi Wijaya', 'team' => 'Tim IT']);
    $this->user = User::create(['name' => 'Levi', 'email' => 'levi@x.test', 'password' => 'password', 'role' => 'admin']);
});

it('menampilkan langkah jadwal dan data diri', function () {
    $this->get('/booking')->assertOk()->assertSee('Kapan Anda berkunjung?')->assertSee('1 · Jadwal');
    $d = bookableDate()->format('Y-m-d');
    $this->get("/booking/data?date={$d}&time=09:00")->assertOk()->assertSee('Lengkapi data Anda')->assertSee('Konfirmasi booking');
});

it('mengarahkan kembali ke langkah 1 bila jadwal tidak valid', function () {
    $this->get('/booking/data?date=2020-01-01&time=09:00')->assertRedirect('/booking');
    $this->get('/booking/data?date='.bookableDate()->format('Y-m-d').'&time=09:30')->assertRedirect('/booking');
    $sat = today()->next(Carbon::SATURDAY)->format('Y-m-d');
    $this->get("/booking/data?date={$sat}&time=09:00")->assertRedirect('/booking');
    $this->get('/booking/data?date[]=x&time=09:00')->assertRedirect('/booking'); // tidak error 500
    $this->get('/booking/data')->assertRedirect('/booking');
    $this->get('/booking/data?date=2026-13-45&time=09:00')->assertRedirect('/booking');
    $this->get('/booking?date=ngawur&time=x')->assertOk();
});

it('tidak bisa booking untuk hari ini, akhir pekan, atau di luar jam slot', function () {
    foreach ([
        ['date' => today()->format('Y-m-d')],
        ['date' => today()->next(Carbon::SUNDAY)->format('Y-m-d')],
        ['time' => '12:00'],
        ['date' => today()->addDays(90)->format('Y-m-d')],
    ] as $bad) {
        $this->post('/booking', bookingPayload($this->host, $bad))->assertSessionHasErrors('time');
    }
    expect(Booking::count())->toBe(0);
});

it('menyimpan booking, memberi notifikasi, dan mengarahkan ke bukti bertanda tangan', function () {
    Http::fake();
    $res = $this->post('/booking', bookingPayload($this->host));
    $b = Booking::firstOrFail();
    expect($b->status)->toBe('menunggu')->and($b->guest_phone)->toBe('081234567890')
        ->and($b->starts_at->format('H:i'))->toBe('09:00')->and($b->ends_at->format('H:i'))->toBe('10:00')
        ->and($b->code)->toBe(sprintf('BKG-%04d', $b->id));
    $res->assertRedirect();
    $this->get($res->headers->get('Location'))->assertOk()->assertSee('Booking berhasil dibuat!')->assertSee('#'.$b->code)->assertSee('Menunggu konfirmasi');
    $this->get("/booking/berhasil/{$b->id}")->assertForbidden(); // tanpa tanda tangan
    expect(AppNotification::where('type', 'booking_new')->where('booking_id', $b->id)->count())->toBe(1);
    Mail::assertSent(BookingMail::class, fn ($m) => $m->hasTo('sari@example.com'));
});

it('menolak booking ganda untuk penanggung jawab yang sama pada jam yang sama', function () {
    $this->post('/booking', bookingPayload($this->host))->assertRedirect();
    $this->post('/booking', bookingPayload($this->host, ['guest_name' => 'Orang Lain']))->assertSessionHasErrors('host_id');
    expect(Booking::count())->toBe(1);
    // penanggung jawab lain, atau jam lain, tetap bisa
    $this->post('/booking', bookingPayload($this->host2, ['guest_name' => 'Orang Lain']))->assertSessionHasNoErrors();
    $this->post('/booking', bookingPayload($this->host, ['time' => '10:00', 'guest_name' => 'Ketiga']))->assertSessionHasNoErrors();
    expect(Booking::count())->toBe(3);
});

it('booking yang ditolak atau dibatalkan melepaskan jadwal', function () {
    $this->post('/booking', bookingPayload($this->host));
    $b = Booking::first();
    $this->actingAs($this->user)->post("/admin/booking/{$b->id}/tolak")->assertSessionHas('success');
    $this->post('/booking', bookingPayload($this->host, ['guest_name' => 'Pengganti']))->assertSessionHasNoErrors();
    expect(Booking::where('status', 'menunggu')->count())->toBe(1);
});

it('memberi ketersediaan jam lewat endpoint JSON', function () {
    $d = bookableDate()->format('Y-m-d');
    $this->getJson("/booking/slot?date={$d}")->assertOk()->assertJsonCount(6, 'slots')->assertJsonPath('slots.0.available', true);
    // semua penanggung jawab terisi pada 09:00 -> jam itu tidak tersedia
    $this->post('/booking', bookingPayload($this->host));
    $this->post('/booking', bookingPayload($this->host2));
    $this->getJson("/booking/slot?date={$d}")->assertJsonPath('slots.0.available', false)->assertJsonPath('slots.1.available', true);
    $this->getJson('/booking/slot?date=2020-01-01')->assertStatus(422);
    $this->getJson('/booking/slot?date=bukan-tanggal')->assertStatus(422);
});

it('resepsionis dapat mengonfirmasi booking dan tidak bisa dua kali', function () {
    Http::fake();
    $this->post('/booking', bookingPayload($this->host));
    $b = Booking::first();
    $this->actingAs($this->user)->post("/admin/booking/{$b->id}/konfirmasi")->assertSessionHas('success');
    expect($b->fresh()->status)->toBe('terkonfirmasi')->and($b->fresh()->confirmed_by)->toBe($this->user->id);
    $this->post("/admin/booking/{$b->id}/konfirmasi")->assertSessionHas('error');
    $this->post("/admin/booking/{$b->id}/tolak")->assertSessionHas('error');
});

it('check-in booking membuat kunjungan berstatus Berkunjung dan hanya pada hari jadwal', function () {
    $this->post('/booking', bookingPayload($this->host));
    $b = Booking::first();
    $this->actingAs($this->user)->post("/admin/booking/{$b->id}/konfirmasi");

    $this->post("/admin/booking/{$b->id}/checkin")->assertSessionHas('error'); // masih besok

    $b->update(['starts_at' => today()->setTime(9, 0), 'ends_at' => today()->setTime(10, 0)]);
    $this->post("/admin/booking/{$b->id}/checkin")->assertRedirect();
    $v = Visit::firstOrFail();
    expect($v->status)->toBe('berkunjung')->and($v->source)->toBe('booking')->and($v->guest_name)->toBe('Budi Santoso')
        ->and($b->fresh()->status)->toBe('hadir')->and($b->fresh()->visit_id)->toBe($v->id);
    $this->post("/admin/booking/{$b->id}/checkin")->assertSessionHas('error'); // tidak bisa dobel
    expect(Visit::count())->toBe(1);
});

it('halaman admin booking, dasbor, dan notifikasi tampil', function () {
    $this->post('/booking', bookingPayload($this->host));
    $b = Booking::first();
    $this->actingAs($this->user);
    $this->get('/admin/booking')->assertOk()->assertSee('Booking mendatang')->assertSee('Budi Santoso')->assertSee('Konfirmasi');
    $this->get('/admin/booking?tab=riwayat&q=zzz&host=abc&date=bukan')->assertOk();
    $this->get("/admin/booking/{$b->id}")->assertOk()->assertSee('Detail booking')->assertSee('#'.$b->code);
    $this->get('/admin')->assertOk()->assertSee('Booking kunjungan')->assertSee('Perlu konfirmasi');
    $this->get('/admin/notifikasi')->assertOk()->assertSee('Booking baru menunggu konfirmasi');
    $n = AppNotification::where('booking_id', $b->id)->where('user_id', $this->user->id)->first();
    $this->get("/admin/notifikasi/{$n->id}/buka")->assertRedirect("/admin/booking/{$b->id}");
    $this->getJson('/admin/notifikasi/poll')->assertJsonPath('latest_type', 'booking_new');
});

it('halaman booking admin memerlukan login', function () {
    $this->get('/admin/booking')->assertRedirect();
    $this->post('/admin/booking/1/konfirmasi')->assertRedirect();
});

it('penanggung jawab yang punya booking tidak bisa dihapus', function () {
    $this->post('/booking', bookingPayload($this->host));
    $this->actingAs($this->user)->delete("/admin/pengaturan/penerima/{$this->host->id}")->assertSessionHas('error');
    expect(Host::find($this->host->id))->not->toBeNull();
});
