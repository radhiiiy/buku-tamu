{{-- Kartu "Booking kunjungan": dipakai di dasbor dan halaman Booking. Variabel: $stats, $rows, $manage --}}
<div class="card card-flush" style="margin-bottom:24px" id="booking-card">
    <div class="bk-head">
        <div><h2>Booking kunjungan</h2><p class="sub">Jadwal mendatang dari booking self-service.</p></div>
        @if ($manage ?? false) <a class="btn" href="{{ route('bookings.index') }}">Kelola semua booking</a> @endif
    </div>
    <div class="bk-tiles">
        <div class="bk-tile bk-blue"><div><b>Booking mendatang</b><small>Seluruh jadwal yang akan datang</small></div><span class="n">{{ $stats['upcoming'] }}</span></div>
        <div class="bk-tile bk-amber"><div><b>Perlu konfirmasi</b><small>Booking baru menunggu persetujuan</small></div><span class="n">{{ $stats['pending'] }}</span></div>
        <div class="bk-tile bk-green"><div><b>Terkonfirmasi</b><small>Siap menyambut pengunjung</small></div><span class="n">{{ $stats['confirmed'] }}</span></div>
    </div>
    @include('partials.booking-table', ['rows' => $rows])
</div>
