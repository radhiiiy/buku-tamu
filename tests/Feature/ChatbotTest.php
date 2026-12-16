<?php

use App\Models\Booking;
use App\Models\Host;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/** Isi respons Gemini (bukan objek respons) untuk Http::sequence(). */
function geminiPayload(array|string $content): array
{
    return ['candidates' => [['content' => ['parts' => [['text' => is_array($content) ? json_encode($content) : $content]]]]]];
}

function chatBotAsk(string $text, array $history = [])
{
    return test()->postJson('/ai/chat', ['messages' => array_merge($history, [['role' => 'user', 'content' => $text]])]);
}

function chatNextWorkday(): string
{
    $d = today()->addDay();
    while ($d->isWeekend()) {
        $d->addDay();
    }

    return $d->format('Y-m-d');
}

beforeEach(function () {
    $this->sari = Host::create(['name' => 'Sari Putri', 'team' => 'Tim Operasional']);
    $this->rina = Host::create(['name' => 'Rina Kusuma', 'team' => 'Keuangan']);
});

it('widget chatbot tampil di halaman publik tapi tidak di halaman bukti', function () {
    $this->get('/')->assertOk()->assertSee('id="cb"', false)->assertSee('TRIMAS AI Assistant')->assertSee('Tanya asisten');
    $this->get('/kunjungan')->assertOk()->assertSee('id="cb"', false);
    $this->get('/booking')->assertOk()->assertSee('id="cb"', false);

    config(['ai.features.chatbot' => false]);
    $this->get('/')->assertOk()->assertDontSee('id="cb"', false);
    chatBotAsk('halo')->assertNotFound();
});

it('chatbot tanpa AI menjelaskan cara booking dan menampilkan jam yang benar-benar kosong', function () {
    Http::fake();
    $res = chatBotAsk('Saya ingin melakukan kunjungan besok. Bagaimana caranya?')->assertOk()->json();

    expect($res['source'])->toBe('rules')
        ->and($res['reply'])->toContain('1. Pilih tanggal kunjungan.')->toContain('4. Pilih karyawan yang ingin ditemui.')->toContain('09.00')
        ->and($res['actions'][0]['url'])->toBe(route('public.booking'));
    Http::assertNothingSent();
});

it('jam yang sudah dibooking tidak lagi ditawarkan', function () {
    $d = chatNextWorkday();
    // Semua penanggung jawab aktif penuh pada 09.00 → jam itu hilang dari daftar.
    foreach (Host::all() as $h) {
        Booking::create([
            'guest_name' => 'X', 'guest_phone' => '081200000000', 'purpose' => 'Rapat', 'host_id' => $h->id, 'status' => 'terkonfirmasi',
            'starts_at' => "{$d} 09:00:00", 'ends_at' => "{$d} 10:00:00", 'consented_at' => now(),
        ]);
    }

    $reply = chatBotAsk('jam berapa yang tersedia?')->assertOk()->json('reply');
    $firstDayLine = explode("\n", $reply)[1] ?? '';
    expect($firstDayLine)->toContain('10.00')->not->toContain('09.00');
});

it('chatbot memahami pertanyaan lain dan memberi tombol yang sesuai', function () {
    config(['ai.driver' => 'none']);
    $visit = chatBotAsk('mau isi buku tamu sekarang')->json();
    expect($visit['actions'][0]['url'])->toBe(route('public.form'));

    expect(chatBotAsk('hubungi resepsionis')->json('reply'))->toContain(Setting::get('reception_email'))
        ->and(chatBotAsk('bagaimana membatalkan booking?')->json('reply'))->toContain('kode booking')
        ->and(chatBotAsk('apakah data saya aman?')->json('reply'))->toContain('hanya dipakai untuk keperluan kunjungan')
        ->and(chatBotAsk('qwerty asdf')->json('actions'))->toBe([]);
});

it('chatbot menyarankan orang yang tepat dan menyiapkan formulir yang terisi', function () {
    $res = chatBotAsk('mau antar kontrak ke bagian keuangan')->assertOk()->json();

    expect($res['reply'])->toContain('Rina Kusuma');
    parse_str(parse_url($res['actions'][0]['url'], PHP_URL_QUERY), $q);
    expect($q['host_id'])->toBe((string) $this->rina->id)->and($q['purpose'])->not->toBe('');

    // Formulir benar-benar terisi dari tautan tadi, tanpa mengorbankan escaping.
    $this->get($res['actions'][0]['url'])->assertOk()
        ->assertSee('value="'.e($q['purpose']).'"', false)
        ->assertSee('value="'.$this->rina->id.'" selected', false);
});

it('isian awal formulir menolak id host palsu dan membuang tag HTML', function () {
    $this->get('/kunjungan?host_id=99999&purpose='.urlencode('<script>alert(1)</script>Rapat'))->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)->assertSee('alert(1)Rapat')
        ->assertDontSee('selected', false);
});

it('chatbot AI memakai fakta server, riwayat percakapan, dan tombol yang dipetakan server', function () {
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => geminiReply([
        'reply' => "Tentu! Langkahnya:\n1. Pilih tanggal.\n2. Pilih jam.", 'action' => 'booking',
    ])]);

    $res = chatBotAsk('bagaimana caranya?', [['role' => 'assistant', 'content' => 'Halo!'], ['role' => 'user', 'content' => 'mau berkunjung besok']])
        ->assertOk()->json();

    expect($res['source'])->toBe('ai')->and($res['reply'])->toContain('Tentu!')
        ->and($res['actions'][0]['url'])->toBe(route('public.booking'));

    Http::assertSent(function ($r) {
        $prompt = $r->data()['contents'][0]['parts'][0]['text'];

        return str_contains($prompt, 'ATURAN BOOKING: hari buka Senin, Selasa, Rabu, Kamis, Jumat')
            && str_contains($prompt, 'KETERSEDIAAN')
            && str_contains($prompt, "{$this->rina->id} | Rina Kusuma | Keuangan")
            && str_contains($prompt, 'TAMU: mau berkunjung besok')
            && str_contains($prompt, 'ASISTEN: Halo!');
    });
});

it('tautan, tag HTML, id host palsu, dan action asing dari AI dibuang', function () {
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
        ->push(geminiPayload([
            'reply' => '<b>Klik</b> https://evil.example/login atau www.evil.example sekarang',
            'action' => 'https://evil.example', 'purpose' => 'x', 'host_id' => 99999,
        ]))
        ->push(geminiPayload([
            'reply' => 'Silakan temui Rina.', 'action' => 'visit', 'purpose' => 'Antar kontrak', 'host_id' => 99999,
        ])),
    ]);

    $res = chatBotAsk('halo')->assertOk()->json();
    expect($res['reply'])->not->toContain('evil')->not->toContain('<')->toContain('Klik')
        ->and($res['actions'])->toBe([]);

    $url = chatBotAsk('antar kontrak ke keuangan')->json('actions.0.url');
    expect($url)->toContain('purpose=')->not->toContain('host_id');
});

it('chatbot jatuh ke jawaban aturan bila AI gagal atau menjawab sampah', function () {
    useGemini();
    Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
        ->push('boom', 500)
        ->push(geminiPayload(['reply' => '   ']))
        ->push(geminiPayload('bukan json sama sekali')),
    ]);

    expect(chatBotAsk('cara booking satu')->json('source'))->toBe('rules')
        ->and(chatBotAsk('cara booking dua')->json('source'))->toBe('rules')
        ->and(chatBotAsk('cara booking tiga')->json('source'))->toBe('rules');
    Http::assertSentCount(3);
});

it('chatbot memvalidasi input dan hanya melayani riwayat yang berakhir pada pesan tamu', function () {
    $this->postJson('/ai/chat', ['messages' => []])->assertStatus(422);
    $this->postJson('/ai/chat', ['messages' => [['role' => 'system', 'content' => 'x']]])->assertStatus(422);
    $this->postJson('/ai/chat', ['messages' => [['role' => 'user', 'content' => str_repeat('a', 401)]]])->assertStatus(422);

    // Percakapan yang berakhir pada jawaban asisten: pesan terakhir tamu tetap yang dijawab.
    $res = $this->postJson('/ai/chat', ['messages' => [['role' => 'user', 'content' => 'hubungi resepsionis'], ['role' => 'assistant', 'content' => 'ok']]])->assertOk()->json();
    expect($res['reply'])->toContain('resepsionis');
});

it('chatbot dibatasi per IP', function () {
    for ($i = 0; $i < 15; $i++) {
        chatBotAsk('halo')->assertOk();
    }
    chatBotAsk('halo')->assertStatus(429);
});

it('bahasa Inggris: sapaan, jawaban cadangan, dan tombol ikut berganti', function () {
    $this->get('/bahasa/en');
    $this->get('/')->assertSee('Ask assistant')->assertSee('How to book a visit');

    $res = chatBotAsk('how do I book a visit?')->json();
    expect($res['reply'])->toContain('1. Choose a date.')->and($res['actions'][0]['label'])->toBe('Start booking');
});

it('navbar admin punya tombol menu, drawer, dan tooltip untuk rel ikon', function () {
    $admin = User::create(['name' => 'Levi', 'email' => 'l@x.test', 'password' => 'password', 'role' => 'admin']);

    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('id="nav-toggle"', false)->assertSee('id="scrim"', false)
        ->assertSee('title="Data kunjungan"', false)->assertSee('aria-current="page"', false);
});

it('saran formulir juga mengikuti bahasa pilihan tamu', function () {
    $this->get('/bahasa/en');
    $this->postJson('/ai/saran', ['text' => 'ab'])->assertStatus(422)->assertJsonValidationErrors('text')
        ->assertSee('Please describe your visit first');
});
