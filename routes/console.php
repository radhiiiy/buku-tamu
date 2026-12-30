<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Artisan::command('cabang:tambah {nama} {slug}', function (string $nama, string $slug) {
    \App\Models\Branch::create(['name' => $nama, 'slug' => \Illuminate\Support\Str::slug($slug), 'location' => $nama]);
    $this->info('Cabang dibuat. Link tamu: '.url('/?cabang='.\Illuminate\Support\Str::slug($slug)));
})->purpose('Tambah cabang baru');
