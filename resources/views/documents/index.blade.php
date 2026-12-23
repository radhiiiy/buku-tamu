@extends('layouts.admin')
@section('title', 'Buku dokumen')
@section('crumb', 'Buku dokumen')
@section('nav', 'documents')
@section('content')
<div class="page-head">
    <div><h1>Buku dokumen</h1><p>Catat dan lacak dokumen masuk serta dokumen keluar.</p></div>
    <div class="actions">
        <a class="btn" href="{{ route('documents.export', request()->except('page')) }}"><x-icon name="download" :size="15" /> Ekspor Excel</a>
        <a class="btn" href="{{ route('documents.create', ['arah' => 'keluar']) }}"><x-icon name="arrow-up-right" :size="15" /> Catat keluar</a>
        <a class="btn btn-primary" href="{{ route('documents.create', ['arah' => 'masuk']) }}"><x-icon name="plus" :size="15" /> Catat masuk</a>
    </div>
</div>

<div class="stats">
    <div class="card stat simple"><div class="l">Dokumen masuk</div><div class="n c-blue">{{ $stats['masuk'] }}</div></div>
    <div class="card stat simple"><div class="l">Belum diserahkan</div><div class="n c-amber">{{ $stats['belumDiserahkan'] }}</div></div>
    <div class="card stat simple"><div class="l">Dokumen keluar</div><div class="n c-blue">{{ $stats['keluar'] }}</div></div>
    <div class="card stat simple"><div class="l">Belum dikirim</div><div class="n c-amber">{{ $stats['belumDikirim'] }}</div></div>
</div>

<div class="card card-flush">
    <nav class="tabs" aria-label="Arah dokumen">
        @foreach (['' => 'Semua'] + \App\Models\Document::DIRECTIONS as $key => $label)
            <a class="{{ $filters['arah'] === $key ? 'on' : '' }}" href="{{ request()->fullUrlWithQuery(['arah' => $key ?: null, 'status' => null, 'page' => null]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" class="filters">
        @if ($filters['arah']) <input type="hidden" name="arah" value="{{ $filters['arah'] }}"> @endif
        <div class="search grow"><x-icon name="search" :size="16" /><input class="input" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari perihal, nomor, pengirim, penerima, atau kode"></div>
        <input class="input" type="date" name="from" value="{{ $filters['from']?->format('Y-m-d') }}" aria-label="Dari tanggal" title="Dari tanggal">
        <input class="input" type="date" name="to" value="{{ $filters['to']?->format('Y-m-d') }}" aria-label="Sampai tanggal" title="Sampai tanggal">
        <select class="input" name="status" aria-label="Status">
            <option value="">Semua status</option>
            @foreach (\App\Models\Document::STATUSES as $key => $label) <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option> @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Terapkan</button>
    </form>

    <div class="table-wrap">
        <table class="t t-cards">
            <thead><tr><th>Kode / tanggal</th><th>Perihal</th><th>Pengirim</th><th>Penerima</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($list as $d)
                <tr>
                    <td><span class="name">{{ $d->code }}</span><small>{{ $d->logged_at->translatedFormat('d M Y') }} · {{ $d->logged_at->format('H.i') }}</small></td>
                    <td><span class="name">{{ $d->subject }}</span><small>{{ $d->type }}{{ $d->number ? ' · '.$d->number : '' }}</small></td>
                    <td>{{ $d->sender }}</td>
                    <td>{{ $d->recipient }}@if ($d->host)<small>PJ: {{ $d->host->name }}</small>@endif</td>
                    <td><x-pill :status="$d->status" :label="$d->status_label" /></td>
                    <td><a class="small b" href="{{ route('documents.show', $d) }}">Detail →</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="center muted" style="padding:40px">Belum ada dokumen yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pager :paginator="$list" noun="dokumen" />
</div>
@endsection
