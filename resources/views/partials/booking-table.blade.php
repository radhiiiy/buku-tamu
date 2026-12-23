<div class="table-wrap">
    <table class="t bk t-cards">
        <thead><tr><th>Pengunjung / kode</th><th>Jadwal kunjungan</th><th>Bertemu dengan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($rows as $b)
            <tr>
                <td><b>{{ $b->guest_name }}</b><small>{{ $b->guest_company ? $b->guest_company.' · ' : '' }}#{{ $b->code }}</small></td>
                <td><b>{{ $b->starts_at->translatedFormat('d M Y') }}</b><small>{{ $b->time_range }}</small></td>
                <td><b>{{ $b->host->name }}</b><small>{{ $b->host->team ?: '—' }}</small></td>
                <td><x-pill :status="$b->status" /></td>
                <td class="bk-act">
                    @if ($b->status === 'menunggu')
                        <form method="POST" action="{{ route('bookings.confirm', $b) }}">@csrf<button class="btn-confirm" type="submit">Konfirmasi</button></form>
                    @else
                        <a class="btn-chip sm" href="{{ route('bookings.show', $b) }}">Detail</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="center muted" style="padding:34px">Belum ada booking pada filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
