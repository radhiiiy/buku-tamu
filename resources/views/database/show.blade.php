@extends('layouts.admin')
@section('title', 'Tabel '.$table)
@section('crumb', 'Lihat database')
@section('nav', 'database')
@section('content')
<a class="back" href="{{ route('database.index') }}"><x-icon name="arrow-left" :size="14" /> Semua tabel</a>
<div class="page-head"><div><h1>{{ $table }}</h1><p>Kolom rahasia disamarkan dan teks panjang dipotong.</p></div></div>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="t t-db">
            <thead><tr>@foreach ($columns as $c)<th title="{{ $c['type'] }}">{{ $c['name'] }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($columns as $c)<td title="{{ $row[$c['name']] ?? '' }}">{{ $row[$c['name']] ?? '—' }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="center muted" style="padding:40px">Tabel ini masih kosong.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pager :paginator="$rows" noun="baris" />
</div>
@endsection
