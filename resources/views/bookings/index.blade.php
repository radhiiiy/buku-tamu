@extends('layouts.admin')
@section('title', 'Booking kunjungan')
@section('crumb', 'Booking kunjungan')
@section('nav', 'bookings')
@section('content')
<div class="card card-flush">
    <div class="bk-head">
        <div><h2>Booking kunjungan</h2><p class="sub">Jadwal mendatang dari booking self-service.</p></div>
        <a class="btn" href="{{ route('public.booking') }}" target="_blank" rel="noopener"><x-icon name="arrow-up-right" :size="14" /> Buka halaman booking</a>
    </div>
    <div class="bk-tiles">
        <div class="bk-tile bk-blue"><div><b>Booking mendatang</b><small>Seluruh jadwal yang akan datang</small></div><span class="n">{{ $stats['upcoming'] }}</span></div>
        <div class="bk-tile bk-amber"><div><b>Perlu konfirmasi</b><small>Booking baru menunggu persetujuan</small></div><span class="n">{{ $stats['pending'] }}</span></div>
        <div class="bk-tile bk-green"><div><b>Terkonfirmasi</b><small>Siap menyambut pengunjung</small></div><span class="n">{{ $stats['confirmed'] }}</span></div>
    </div>

    <nav class="tabs" aria-label="Filter booking" style="border-top:1px solid var(--line)">
        @foreach ($tabs as $key => $label)
            <a class="{{ $tab === $key ? 'on' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => $key === 'mendatang' ? null : $key, 'page' => null]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <form method="GET" class="filters">
        @if ($tab !== 'mendatang') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
        <div class="search grow"><x-icon name="search" :size="16" /><input class="input" type="search" name="q" value="{{ $term }}" placeholder="Cari nama, instansi, atau kode booking"></div>
        <input class="input" type="date" name="date" value="{{ $date?->format('Y-m-d') }}" aria-label="Tanggal jadwal">
        <select class="input" name="host" aria-label="Penanggung jawab">
            <option value="">Semua penanggung jawab</option>
            @foreach ($hosts as $h) <option value="{{ $h->id }}" @selected($hostId === $h->id)>{{ $h->name }}</option> @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Terapkan</button>
    </form>
    @include('partials.booking-table', ['rows' => $list])
    <x-pager :paginator="$list" noun="booking" />
</div>
@endsection
