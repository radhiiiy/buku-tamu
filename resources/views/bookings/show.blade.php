@extends('layouts.admin')
@section('title', 'Detail booking')
@section('crumb', 'Detail booking')
@section('nav', 'bookings')
@section('content')
<a class="back" href="{{ route('bookings.index') }}"><x-icon name="arrow-left" :size="14" /> Booking kunjungan</a>
<div class="page-head">
    <div><h1>Detail booking</h1><p>#{{ $booking->code }} · dibuat {{ $booking->created_at->translatedFormat('d F Y, H.i') }}</p></div>
</div>

<div class="grid-main">
    <div class="stack">
        <div class="card card-flush">
            <div class="info-head"><h2>Informasi pengunjung</h2><x-pill :status="$booking->status" /></div>
            <dl class="kvs info-body">
                <div class="kv"><dt>Nama lengkap</dt><dd>{{ $booking->guest_name }}</dd></div>
                <div class="kv"><dt>Instansi / perusahaan</dt><dd>{{ $booking->guest_company ?: '—' }}</dd></div>
                <div class="kv"><dt>Nomor WhatsApp</dt><dd>{{ $booking->guest_phone }}</dd></div>
                <div class="kv"><dt>Tujuan kunjungan</dt><dd>{{ $booking->purpose }}</dd></div>
                <div class="kv"><dt>Bertemu dengan</dt><dd>{{ $booking->host->label }}</dd></div>
                <div class="kv"><dt>Catatan</dt><dd>{{ $booking->notes ?: '—' }}</dd></div>
            </dl>
        </div>
        <div class="card">
            <h2>Jadwal kunjungan</h2>
            <div class="sum-row" style="margin-top:12px"><span>Tanggal</span><b>{{ $booking->starts_at->translatedFormat('l, j F Y') }}</b></div>
            <div class="sum-row"><span>Jam</span><b>{{ $booking->time_range }}</b></div>
            @if ($booking->confirmer)<div class="sum-row"><span>{{ $booking->status === 'ditolak' ? 'Ditolak oleh' : 'Diproses oleh' }}</span><b>{{ $booking->confirmer->name }}</b></div>@endif
            @if ($booking->visit)<div class="sum-row"><span>Kunjungan</span><b><a href="{{ route('visits.show', $booking->visit) }}">#{{ $booking->visit->code }}</a></b></div>@endif
        </div>
    </div>

    <div class="card">
        <h2>Tindak lanjut booking</h2>
        <p class="sub">
            @if ($booking->status === 'menunggu') Konfirmasi setelah penanggung jawab menyetujui jadwal ini.
            @elseif ($booking->status === 'terkonfirmasi') Jadwal siap. Saat tamu tiba, lakukan check-in.
            @elseif ($booking->status === 'hadir') Tamu sudah hadir dan tercatat sebagai kunjungan.
            @elseif ($booking->status === 'ditolak') Booking ini ditolak.
            @else Booking ini dibatalkan. @endif
        </p>
        <div class="act-stack" style="margin-top:16px">
            @if ($booking->status === 'menunggu')
                <form method="POST" action="{{ route('bookings.confirm', $booking) }}">@csrf<button class="btn btn-primary btn-block" style="justify-content:flex-start"><x-icon name="check" :size="15" /> Konfirmasi booking</button></form>
                <form method="POST" action="{{ route('bookings.reject', $booking) }}" onsubmit="return confirm('Tolak booking {{ e($booking->guest_name) }}?')" class="center">@csrf<button class="btn-danger-link">Tolak booking</button></form>
            @elseif ($booking->status === 'terkonfirmasi')
                @if ($booking->starts_at->isToday())
                    <form method="POST" action="{{ route('bookings.checkin', $booking) }}">@csrf<button class="btn btn-primary btn-block" style="justify-content:flex-start"><x-icon name="check" :size="15" /> Check-in tamu sekarang</button></form>
                @else
                    <p class="muted small">Check-in tersedia pada hari jadwal ({{ $booking->starts_at->translatedFormat('d M Y') }}).</p>
                @endif
            @endif
            @if (in_array($booking->status, ['menunggu', 'terkonfirmasi'], true))
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan booking {{ e($booking->guest_name) }}?')" class="center">@csrf<button class="btn-danger-link">Batalkan booking</button></form>
            @endif
        </div>
    </div>
</div>
@endsection
