<?php

use App\Models\Booking;
use App\Models\Host;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Services\AiService;
use App\Services\DataAssistantService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Jawaban palsu Gemini yang membawa satu objek JSON. */
function geminiReply(array $json, int $status = 200)
{
    return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode($json)]]]]]], $status);
}

function useGemini(): void
{
    config(['ai.driver' => 'gemini', 'ai.gemini.key' => 'test-key', 'ai.gemini.model' => 'test-model']);
}

function aiNextWorkday(): Carbon
{
    $d = today()->addDay();
    while ($d->isWeekend()) {
        $d->addDay();
    }

    return $d;
}

/** Dibuat langsung lewat model agar callback "setelah respons" dari pembuatan booking tidak ikut terpicu ulang di request berikutnya. */
function aiMakeBooking(Host $host, string $time = '09:00'): Booking
{
    $start = aiNextWorkday()->setTimeFromTimeString($time);

    return Booking::create([
        'guest_name' => 'Budi Santoso', 'guest_phone' => '081234567890', 'guest_company' => 'PT Maju Bersama',
        'purpose' => 'Rapat / pertemuan', 'host_id' => $host->id, 'starts_at' => $start,
        'ends_at' => $start->copy()->addHour(), 'status' => 'menunggu', 'consented_at' => now(),
    ]);
}

function aiMakeVisit(Host $host, array $over = []): Visit
{
    return Visit::create(array_merge([
        'guest_name' => 'Tamu', 'guest_phone' => '081200000000', 'purpose' => 'Rapat / pertemuan',
        'host_id' => $host->id, 'status' => 'selesai', 'arrived_at' => now()->startOfDay()->addHours(9),
    ], $over));
}

beforeEach(function () {
    Mail::fake();
    $this->sari = Host::create(['name' => 'Sari Putri', 'team' => 'Tim Operasional', 'phone' => '081234567000']);
    $this->rina = Host::create(['name' => 'Rina Kusuma', 'team' => 'Keuangan']);
    $this->admin = User::create(['name' => 'Levi', 'email' => 'levi@x.test', 'password' => 'password', 'role' => 'superadmin']);
});

// ══ Saran tujuan & penanggung jawab ═══════════════════════════════════════

it('saran tanpa AI memakai kata kunci dan tidak memanggil internet', function () {
    Http::fake();
    $this->postJson('/ai/saran', ['text' => 'mau antar kontrak ke bagian keuangan'])
        ->assertOk()
        ->assertJson(['source' => 'rules', 'host_id' => $this->rina->id, 'purpose' => 'Pengiriman dokumen / paket']);
    Http::assertNothingSent();
});

it('saran lewat AI memilih penanggung jawab dan hanya mengirim teks serta daftar host', function () {
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => geminiReply([
        'purpose' => 'Mengantar kontrak kerja sama', 'host_id' => $this->rina->id, 'reason' => 'Bagian keuangan menangani kontrak.',
    ])]);

    $this->postJson('/ai/saran', ['text' => 'mau antar kontrak ke bagian keuangan'])
        ->assertOk()
        ->assertJson(['source' => 'ai', 'host_id' => $this->rina->id, 'host_label' => 'Rina Kusuma · Keuangan', 'purpose' => 'Mengantar kontrak kerja sama']);

    Http::assertSent(function ($r) {
        $prompt = $r->data()['contents'][0]['parts'][0]['text'];

        return $r->hasHeader('x-goog-api-key', 'test-key')
            && str_contains($prompt, 'mau antar kontrak')
            && str_contains($prompt, "{$this->rina->id} | Rina Kusuma | Keuangan");
    });
});

it('id penanggung jawab karangan AI ditolak dan tag HTML dibuang', function () {
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => geminiReply([
        'purpose' => '<b>Rapat</b><script>alert(1)</script>', 'host_id' => 99999, 'reason' => 'asal',
    ])]);

    $res = $this->postJson('/ai/saran', ['text' => 'mau rapat'])->assertOk()->json();
    expect($res['host_id'])->toBeNull()
        ->and($res['reason'])->toBeNull()
        ->and($res['purpose'])->not->toContain('<');
});

it('saran jatuh ke aturan sederhana bila AI error', function () {
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429)]);

    $this->postJson('/ai/saran', ['text' => 'urusan tagihan invoice'])
        ->assertOk()->assertJson(['source' => 'rules', 'host_id' => $this->rina->id]);
});

it('pada booking, penanggung jawab yang bentrok tidak disarankan', function () {
    aiMakeBooking($this->sari);

    $busy = $this->postJson('/ai/saran', ['text' => 'ketemu tim operasional', 'date' => aiNextWorkday()->format('Y-m-d'), 'time' => '09:00'])->assertOk()->json();
    $free = $this->postJson('/ai/saran', ['text' => 'ketemu tim operasional', 'date' => aiNextWorkday()->format('Y-m-d'), 'time' => '10:00'])->assertOk()->json();

    expect($busy['host_id'])->toBeNull()->and($free['host_id'])->toBe($this->sari->id);
});

it('saran menolak teks terlalu pendek dan bisa dimatikan', function () {
    $this->postJson('/ai/saran', ['text' => 'ab'])->assertStatus(422);

    $this->get('/kunjungan')->assertOk()->assertSee('Bantu isi');
    config(['ai.features.suggest' => false]);
    $this->get('/kunjungan')->assertOk()->assertDontSee('Bantu isi');
    $this->postJson('/ai/saran', ['text' => 'mau rapat'])->assertNotFound();
});

// ══ Pesan WhatsApp yang disesuaikan ═══════════════════════════════════════

function aiWhatsAppOn(): void
{
    config(['whatsapp.driver' => 'fonnte', 'whatsapp.fonnte.token' => 'tok']);
    useGemini();
}

function aiFonnteMessages(): array
{
    return collect(Http::recorded())
        ->filter(fn ($pair) => str_contains($pair[0]->url(), 'fonnte'))
        ->map(fn ($pair) => $pair[0]['message'])->values()->all();
}

it('konfirmasi booking ditulis ulang AI bila kode dan jam tetap ada', function () {
    $b = aiMakeBooking($this->sari);
    aiWhatsAppOn();
    Http::fake([
        'generativelanguage.googleapis.com/*' => geminiReply(['message' => "Halo Budi, booking {$b->code} sudah kami konfirmasi untuk pukul 09.00. Sampai jumpa!"]),
        'api.fonnte.com/*' => Http::response(['status' => true]),
    ]);

    $this->actingAs($this->admin)->post("/admin/booking/{$b->id}/konfirmasi")->assertRedirect();

    $sent = aiFonnteMessages();
    expect($sent)->toHaveCount(1)
        ->and($sent[0])->toContain('Halo Budi')->toContain($b->code)->toContain(config('app.name'));
});

it('pesan AI yang menghilangkan kode booking diganti pesan standar', function () {
    $b = aiMakeBooking($this->sari);
    aiWhatsAppOn();
    Http::fake([
        'generativelanguage.googleapis.com/*' => geminiReply(['message' => 'Halo Budi, booking Anda sudah dikonfirmasi.']),
        'api.fonnte.com/*' => Http::response(['status' => true]),
    ]);

    $this->actingAs($this->admin)->post("/admin/booking/{$b->id}/konfirmasi");

    expect(aiFonnteMessages()[0])->toContain('Mohon datang 10 menit lebih awal')->toContain($b->code);
});

it('pesan AI yang memuat tautan ditolak', function () {
    $b = aiMakeBooking($this->sari);
    aiWhatsAppOn();
    Http::fake([
        'generativelanguage.googleapis.com/*' => geminiReply(['message' => "Booking {$b->code} 09.00 ok, klik https://evil.example/x"]),
        'api.fonnte.com/*' => Http::response(['status' => true]),
    ]);

    $this->actingAs($this->admin)->post("/admin/booking/{$b->id}/konfirmasi");

    expect(aiFonnteMessages()[0])->not->toContain('evil.example')->toContain('Mohon datang 10 menit lebih awal');
});

it('kegagalan AI tidak menghentikan pengiriman WhatsApp', function () {
    $b = aiMakeBooking($this->sari);
    aiWhatsAppOn();
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response('boom', 500),
        'api.fonnte.com/*' => Http::response(['status' => true]),
    ]);

    $this->actingAs($this->admin)->post("/admin/booking/{$b->id}/konfirmasi")->assertRedirect();

    expect(aiFonnteMessages())->toHaveCount(1)->and(aiFonnteMessages()[0])->toContain('dikonfirmasi');
});

it('penolakan booking menawarkan jadwal pengganti milik penanggung jawab yang sama', function () {
    $b = aiMakeBooking($this->sari);
    aiWhatsAppOn();
    Http::fake([
        'generativelanguage.googleapis.com/*' => geminiReply(['message' => "Mohon maaf Budi, {$b->code} belum bisa kami setujui. Bisa ganti jadwal?"]),
        'api.fonnte.com/*' => Http::response(['status' => true]),
    ]);

    $this->actingAs($this->admin)->post("/admin/booking/{$b->id}/tolak");

    Http::assertSent(function ($r) {
        if (! str_contains($r->url(), 'googleapis')) {
            return false;
        }
        $prompt = $r->data()['contents'][0]['parts'][0]['text'];

        return str_contains($prompt, 'booking ditolak') && preg_match('/JADWAL PENGGANTI:\n- \S+, \d{2} \S+ \d{4}, \d{2}\.\d{2} WIB/u', $prompt) === 1;
    });
    // Nomor telepon tamu tidak pernah ikut ke AI.
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'googleapis') && str_contains(json_encode($r->data()), '081234567890'));
});

it('AI tidak dipanggil bila WhatsApp hanya mode log, AI dimatikan, atau saklar personalisasi mati', function () {
    $b1 = aiMakeBooking($this->sari, '09:00');
    $b2 = aiMakeBooking($this->sari, '10:00');
    $b3 = aiMakeBooking($this->sari, '11:00');
    Http::fake(['*' => Http::response(['status' => true])]);

    // 1) driver WhatsApp = log (tidak benar-benar terkirim)
    useGemini();
    $this->actingAs($this->admin)->post("/admin/booking/{$b1->id}/konfirmasi");
    // 2) WhatsApp aktif tapi AI mati
    config(['whatsapp.driver' => 'fonnte', 'whatsapp.fonnte.token' => 'tok', 'ai.driver' => 'none']);
    $this->actingAs($this->admin)->post("/admin/booking/{$b2->id}/konfirmasi");
    // 3) keduanya aktif tapi saklar admin mati
    useGemini();
    Setting::put('ai_whatsapp', false);
    $this->actingAs($this->admin)->post("/admin/booking/{$b3->id}/konfirmasi");

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'googleapis'));
});

it('hanya admin yang boleh mengubah saklar personalisasi WhatsApp', function () {
    $this->actingAs($this->admin)->put('/admin/pengaturan/ai', [])->assertRedirect();
    expect(Setting::bool('ai_whatsapp', true))->toBeFalse();

    $this->actingAs($this->admin)->put('/admin/pengaturan/ai', ['ai_whatsapp' => '1']);
    expect(Setting::bool('ai_whatsapp', false))->toBeTrue();

    $staff = User::create(['name' => 'Resepsionis', 'email' => 'r@x.test', 'password' => 'password', 'role' => 'resepsionis']);
    $this->actingAs($staff)->put('/admin/pengaturan/ai', [])->assertForbidden();
});

// ══ Tanya data ════════════════════════════════════════════════════════════

it('halaman tanya data wajib login', function () {
    $this->get('/admin/asisten')->assertRedirect('/masuk');
    $this->actingAs($this->admin)->get('/admin/asisten')->assertOk()->assertSee('TRIMAS Data Assistant');
});

it('menjawab jumlah tamu hari ini tanpa AI', function () {
    aiMakeVisit($this->sari);
    aiMakeVisit($this->sari);
    aiMakeVisit($this->rina, ['arrived_at' => now()->subDay()]);

    $this->actingAs($this->admin)->get('/admin/asisten?q='.urlencode('Berapa tamu hari ini?'))
        ->assertOk()->assertSee('Ada 2 kunjungan pada hari ini')->assertSee('Dibaca dengan aturan sederhana');
});

it('mengelompokkan per penanggung jawab dan menyebut yang terbanyak', function () {
    aiMakeVisit($this->sari);
    aiMakeVisit($this->sari);
    aiMakeVisit($this->rina);

    $res = app(DataAssistantService::class)->ask('Siapa penanggung jawab yang paling sering dikunjungi bulan ini?');

    expect($res['columns'])->toBe(['Penanggung jawab', 'Jumlah'])
        ->and($res['rows'][0])->toBe(['Sari Putri', 2])
        ->and($res['answer'])->toContain('Terbanyak: Sari Putri (2)');
});

it('menghitung rata-rata durasi kunjungan selesai', function () {
    aiMakeVisit($this->sari, ['checked_out_at' => now()->startOfDay()->addHours(9)->addMinutes(30)]);
    aiMakeVisit($this->sari, ['checked_out_at' => now()->startOfDay()->addHours(10)]);

    expect(app(DataAssistantService::class)->ask('Rata-rata durasi kunjungan hari ini')['answer'])
        ->toContain('Rata-rata durasi kunjungan 45 menit')->toContain('2 kunjungan selesai');
});

it('daftar tamu tidak pernah menampilkan nomor telepon', function () {
    aiMakeVisit($this->sari, ['guest_name' => 'Budi Santoso', 'guest_phone' => '081299998888']);

    $this->actingAs($this->admin)->get('/admin/asisten?q='.urlencode('Daftar tamu hari ini'))
        ->assertOk()->assertSee('Budi Santoso')->assertDontSee('081299998888');
});

it('membaca nama penanggung jawab dan instansi sebagai filter', function () {
    aiMakeVisit($this->sari, ['guest_company' => 'PT Maju Bersama']);
    aiMakeVisit($this->sari, ['guest_company' => 'CV Lain']);
    aiMakeVisit($this->rina, ['guest_company' => 'PT Maju Bersama']);

    $svc = app(DataAssistantService::class);
    expect($svc->ask('Berapa tamu dari PT Maju bulan ini?')['answer'])->toContain('Ada 2 kunjungan')
        ->and($svc->ask('Berapa tamu yang bertemu Sari hari ini?')['answer'])->toContain('Ada 2 kunjungan')
        ->and($svc->ask('Berapa tamu Sari dari PT Maju hari ini?')['answer'])->toContain('Ada 1 kunjungan');
});

it('mengelompokkan per jam secara kronologis', function () {
    aiMakeVisit($this->sari, ['arrived_at' => now()->startOfDay()->addHours(14)]);
    aiMakeVisit($this->sari, ['arrived_at' => now()->startOfDay()->addHours(9)]);
    aiMakeVisit($this->sari, ['arrived_at' => now()->startOfDay()->addHours(9)->addMinutes(20)]);

    $res = app(DataAssistantService::class)->ask('Per jam, 30 hari terakhir');
    expect($res['rows'])->toBe([['09.00–09.59', 2], ['14.00–14.59', 1]]);
});

it('bisa menjawab pertanyaan tentang booking', function () {
    aiMakeBooking($this->sari);

    $res = app(DataAssistantService::class)->ask('Berapa booking yang menunggu bulan ini dan minggu depan?');
    expect($res['interpretation'])->toContain('Data: booking');

    $res = app(DataAssistantService::class)->ask('Daftar booking mendatang');
    expect($res['rows'])->toHaveCount(1)->and($res['rows'][0][0])->toStartWith('BKG-');
});

it('rencana dari AI dipakai dan angkanya tetap dihitung server', function () {
    aiMakeVisit($this->sari);
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => geminiReply([
        'entity' => 'visits', 'metric' => 'count', 'group_by' => 'host',
        'from' => today()->format('Y-m-d'), 'to' => today()->format('Y-m-d'),
        'filters' => ['status' => ['selesai']], 'order' => 'desc', 'sort' => 'count', 'limit' => 5,
    ])]);

    $res = app(DataAssistantService::class)->ask('siapa yang paling sibuk hari ini');

    expect($res['source'])->toBe('ai')->and($res['rows'])->toBe([['Sari Putri', 1]]);
    // Data tamu tidak ikut dikirim: hanya pertanyaan dan nama penanggung jawab.
    Http::assertSent(fn ($r) => ! str_contains(json_encode($r->data()), '081200000000') && ! str_contains(json_encode($r->data()), 'guest_'));
});

it('rencana jahat dari AI dinetralkan oleh validasi', function () {
    $plan = app(DataAssistantService::class)->sanitize([
        'entity' => 'users; DROP TABLE visits', 'metric' => 'sql', 'group_by' => 'password',
        'from' => "2026-01-01' OR 1=1", 'to' => 'besok',
        'filters' => ['status' => ["x' OR 1=1", 'selesai'], 'host' => "%' OR '1'='1", 'company' => ['array']],
        'order' => 'sideways', 'limit' => 999999,
    ]);

    expect($plan['entity'])->toBe('visits')->and($plan['metric'])->toBe('count')->and($plan['group_by'])->toBeNull()
        ->and($plan['status'])->toBe(['selesai'])->and($plan['host'])->not->toContain('%')
        ->and($plan['company'])->toBe('')->and($plan['order'])->toBe('desc')->and($plan['limit'])->toBe(50)
        ->and($plan['to'])->toBe(today()->format('Y-m-d'));
});

it('rencana AI yang rusak atau jawaban bukan JSON jatuh ke aturan sederhana', function () {
    aiMakeVisit($this->sari);
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Maaf, saya tidak bisa.']]]]]])]);

    $res = app(DataAssistantService::class)->ask('Berapa tamu hari ini?');
    expect($res['source'])->toBe('rules')->and($res['answer'])->toContain('Ada 1 kunjungan');
});

it('nama penanggung jawab yang tidak ada dijawab dengan jelas', function () {
    $res = app(DataAssistantService::class)->execute(app(DataAssistantService::class)->sanitize(['filters' => ['host' => 'Zzzz']]));
    expect($res['answer'])->toContain('Tidak ada penanggung jawab');
});

// ══ AiService ═════════════════════════════════════════════════════════════

it('AiService membatasi jumlah panggilan per menit dan memakai cache untuk prompt yang sama', function () {
    useGemini();
    config(['ai.max_per_minute' => 2]);
    Http::fake(['generativelanguage.googleapis.com/*' => geminiReply(['ok' => true])]);
    $ai = app(AiService::class);

    expect($ai->json('s', 'a'))->toBe(['ok' => true])
        ->and($ai->json('s', 'a'))->toBe(['ok' => true]) // cache, tidak menambah panggilan
        ->and($ai->json('s', 'b'))->toBe(['ok' => true])
        ->and($ai->json('s', 'c'))->toBeNull();          // batas 2 per menit tercapai

    Http::assertSentCount(2);
});

it('AiService membaca JSON yang dibungkus pagar kode dan tidak pernah melempar error', function () {
    $ai = app(AiService::class);
    expect($ai->decode("Berikut:\n```json\n{\"a\": 1}\n```"))->toBe(['a' => 1])
        ->and($ai->decode('bukan json'))->toBeNull();

    useGemini();
    Http::fake(['*' => Http::response('', 500)]);
    expect($ai->json('s', 'x'))->toBeNull();

    Http::fake(fn () => throw new RuntimeException('network down'));
    expect($ai->json('s', 'y'))->toBeNull();
});

it('driver OpenAI-compatible (Groq/OpenRouter) juga didukung', function () {
    config(['ai.driver' => 'openai', 'ai.openai.key' => 'gsk-test', 'ai.openai.base_url' => 'https://api.groq.com/openai/v1', 'ai.openai.model' => 'm']);
    Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => '{"purpose":"Rapat","host_id":null}']]]])]);

    expect(app(AiService::class)->json('s', 'u'))->toBe(['purpose' => 'Rapat', 'host_id' => null]);
    Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer gsk-test') && $r['response_format']['type'] === 'json_object');
});

it('kotak saran tampil di langkah data diri booking dan membawa jadwal terpilih', function () {
    $d = aiNextWorkday()->format('Y-m-d');

    $this->get("/booking/data?date={$d}&time=09:00")->assertOk()
        ->assertSee('id="ai-box"', false)->assertSee("data-date=\"{$d}\"", false)->assertSee('data-time="09:00"', false);
});

it('jawaban AI yang bukan rencana query ditolak, bukan ditebak dengan nilai bawaan', function () {
    aiMakeVisit($this->sari);
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => geminiReply(['reply' => 'Halo!', 'action' => null])]);

    $res = app(DataAssistantService::class)->ask('Siapa penanggung jawab yang paling sering dikunjungi bulan ini?');

    expect($res['source'])->toBe('rules')->and($res['columns'])->toBe(['Penanggung jawab', 'Jumlah']);
});
