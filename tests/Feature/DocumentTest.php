<?php

use App\Models\Document;
use App\Models\User;
use App\Services\DataAssistantService;

beforeEach(function () {
    $this->user = User::create(['name' => 'Rina', 'email' => 'rina@x.test', 'password' => 'password', 'role' => 'resepsionis']);
});

function documentPayload(array $over = []): array
{
    return array_merge([
        'direction' => 'masuk', 'type' => 'Surat', 'number' => '01/XII/2026', 'subject' => 'Undangan rapat',
        'sender' => 'PT Maju', 'recipient' => 'Sari', 'logged_at' => now()->format('Y-m-d\TH:i'),
    ], $over);
}

it('mewajibkan login', function () {
    $this->get('/admin/dokumen')->assertRedirect('/masuk');
    $this->post('/admin/dokumen', documentPayload())->assertRedirect('/masuk');
    expect(Document::count())->toBe(0);
});

it('mencatat dokumen masuk dan keluar dengan status awal yang sesuai', function (string $direction, string $status, string $code) {
    $this->actingAs($this->user)->post('/admin/dokumen', documentPayload(['direction' => $direction]))->assertRedirect();

    $document = Document::sole();
    expect($document->status)->toBe($status)->and($document->code)->toStartWith($code)->and($document->created_by)->toBe($this->user->id);
    $this->get("/admin/dokumen/{$document->id}")->assertOk()->assertSee('Undangan rapat');
    $this->get("/admin/dokumen/{$document->id}/ubah")->assertOk();
})->with([['masuk', 'diterima', 'DM-'], ['keluar', 'diproses', 'DK-']]);

it('menolak data yang tidak lengkap', function () {
    $this->actingAs($this->user)->post('/admin/dokumen', ['direction' => 'lain'])
        ->assertSessionHasErrors(['direction', 'type', 'subject', 'sender', 'recipient', 'logged_at']);
});

it('menandai dokumen selesai hanya sekali', function () {
    $document = Document::factory()->create();
    $url = "/admin/dokumen/{$document->id}/selesai";

    $this->actingAs($this->user)->post($url)->assertSessionHasErrors('completed_note');
    $this->post($url, ['completed_note' => 'Sari'])->assertSessionHas('success');
    $this->post($url, ['completed_note' => 'Orang lain'])->assertSessionHas('error');

    expect($document->refresh()->status)->toBe('diserahkan')->and($document->completed_note)->toBe('Sari');
});

it('tidak mengubah arah dokumen saat diedit', function () {
    $document = Document::factory()->create();

    $this->actingAs($this->user)->put("/admin/dokumen/{$document->id}", documentPayload(['direction' => 'keluar', 'subject' => 'Baru']))->assertRedirect();

    expect($document->refresh()->direction)->toBe('masuk')->and($document->subject)->toBe('Baru');
});

it('menyaring daftar dan mengekspor Excel', function () {
    Document::factory()->create(['subject' => 'Berkas masuk A']);
    Document::factory()->outgoing()->create(['subject' => 'Berkas keluar B']);

    $this->actingAs($this->user)->get('/admin/dokumen?arah=keluar')->assertSee('Berkas keluar B')->assertDontSee('Berkas masuk A');
    $this->get('/admin/dokumen?q[]=x&from=2026-13-45')->assertOk();
    $this->get('/admin/dokumen/ekspor')->assertOk()->assertDownload();
});

it('hanya mengizinkan admin menghapus', function () {
    $document = Document::factory()->create();

    $this->actingAs($this->user)->delete("/admin/dokumen/{$document->id}")->assertForbidden();
    $this->user->update(['role' => 'admin']);
    $this->delete("/admin/dokumen/{$document->id}")->assertRedirect('/admin/dokumen');

    expect(Document::count())->toBe(0);
});

it('menerima jenis dokumen yang diketik sendiri', function () {
    $this->actingAs($this->user)->post('/admin/dokumen', documentPayload(['type' => 'Ijazah titipan']))->assertSessionHasNoErrors();

    expect(Document::sole()->type)->toBe('Ijazah titipan');
});

it('menjawab pertanyaan dokumen lewat Tanya data', function () {
    Document::factory()->create(['subject' => 'Surat tertahan', 'logged_at' => now()->subDays(60)]);
    Document::factory()->create(['subject' => 'Surat beres', 'status' => 'diserahkan']);
    Document::factory()->outgoing()->create(['type' => 'Invoice']);
    $assistant = app(DataAssistantService::class);

    $pending = $assistant->ask('Surat masuk mana yang belum diserahkan?');
    expect($pending['rows'])->toHaveCount(1)->and($pending['rows'][0][1])->toBe('Surat tertahan');

    expect($assistant->ask('Berapa dokumen keluar hari ini?')['answer'])->toContain('Ada 1 dokumen');
    expect($assistant->ask('Dokumen per jenis 90 hari terakhir')['rows'])->toEqualCanonicalizing([['Surat', 2], ['Invoice', 1]]);
});

it('tetap membaca pertanyaan tamu sebagai kunjungan', function () {
    expect(app(DataAssistantService::class)->ask('Berapa tamu yang mengantar dokumen hari ini?')['interpretation'])->toStartWith('Data: kunjungan');
});
