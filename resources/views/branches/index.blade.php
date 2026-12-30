@extends('layouts.admin')
@section('title', 'Cabang')
@section('crumb', 'Cabang')
@section('nav', 'branches')
@section('content')
<style>
    .br-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));align-items:start}
    .br-card{display:flex;flex-direction:column;gap:12px;min-width:0;overflow-wrap:anywhere}
    .br-off{border-style:dashed}
    .br-top,.br-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between}
    .br-nums{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center}
    .br-nums b{display:block;font-size:22px}
    .br-row .input{flex:1 1 160px;min-width:0}
    .br-card .btn,.br-new .btn,.br-card summary,.br-new summary{min-height:44px}
    .br-card summary,.br-new summary{cursor:pointer;font-weight:700;display:flex;align-items:center}
    .br-new{margin-bottom:16px}
    .br-form{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));margin-top:12px}
    .br-f{display:grid;gap:6px;font-weight:600;align-content:start}
    .br-f small{color:#dc2626}
    .br-card .input,.br-new .input{font-size:16px;width:100%}
    @media (max-width:480px){.br-form .btn,.br-row .btn{width:100%;justify-content:center}}
</style>
<div class="page-head">
    <div><h1>Cabang</h1><p>Kelola cabang dan bagikan link buku tamu masing-masing.</p></div>
</div>
@error('branch') <div class="card" role="alert">{{ $message }}</div> @enderror

<details class="card br-new" @if ($errors->new->any() || $branches->count() < 2) open @endif>
    <summary>+ Tambah cabang</summary>
    <form method="post" action="{{ route('branches.store') }}" class="br-form">
        @csrf
        @include('branches._fields', ['branch' => null, 'bag' => 'new'])
        <label class="br-f">Kode link (tidak bisa diubah)
            <input class="input" name="slug" value="{{ old('slug') }}" placeholder="bakauheni" pattern="[A-Za-z0-9_\-]+" required autocapitalize="none">
            @error('slug', 'new') <small role="alert">{{ $message }}</small> @enderror
        </label>
        <div><button class="btn btn-primary">Simpan cabang</button></div>
    </form>
</details>

<div class="br-grid">
    @foreach ($branches as $branch)
        @php($link = url('/?cabang='.$branch->slug))
        <article class="card br-card {{ $branch->is_active ? '' : 'br-off' }}">
            <div class="br-top">
                <h2>{{ $branch->name }}</h2>
                <span class="pill {{ $branch->is_active ? 'pill-hadir' : 'pill-dibatalkan' }}">{{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            <div class="sub">{{ $branch->location ?: 'Lokasi belum diisi' }}</div>
            <div class="br-nums">
                <div><b>{{ $users[$branch->id] ?? 0 }}</b>Akun</div>
                <div><b>{{ $hosts[$branch->id] ?? 0 }}</b>Penerima</div>
                <div><b>{{ $visits[$branch->id] ?? 0 }}</b>Kunjungan</div>
            </div>
            @if ($branch->is_active)
                <div class="br-row">
                    <input class="input" readonly value="{{ $link }}" aria-label="Link tamu {{ $branch->name }}" onfocus="this.select()">
                    <button type="button" class="btn" data-copy="{{ $link }}">Salin link</button>
                </div>
            @endif
            <div class="br-row">
                <a class="btn" href="{{ route('dashboard', ['pindah_cabang' => $branch->id]) }}">Buka dasbor</a>
                <form method="post" action="{{ route('branches.toggle', $branch) }}" onsubmit="return confirm('Ubah status cabang ini?')">
                    @csrf
                    <button class="btn">{{ $branch->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
            </div>
            <details @if ($errors->getBag('b'.$branch->id)->any()) open @endif>
                <summary>Ubah data</summary>
                <form method="post" action="{{ route('branches.update', $branch) }}" class="br-form">
                    @csrf @method('put')
                    @include('branches._fields', ['bag' => 'b'.$branch->id])
                    <div><button class="btn btn-primary">Simpan perubahan</button></div>
                </form>
            </details>
        </article>
    @endforeach
</div>
<script>
    document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'Tersalin ✓'; }
        catch (e) { const i = b.previousElementSibling; i.focus(); i.select(); b.textContent = 'Tekan lama / Ctrl+C'; }
    }));
</script>
@endsection
