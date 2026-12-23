@extends('layouts.admin')
@section('title', 'Lihat database')
@section('crumb', 'Lihat database')
@section('nav', 'database')
@section('content')
<div class="page-head"><div><h1>Lihat database</h1><p>Hanya membaca. Data tidak bisa diubah dari halaman ini.</p></div></div>
<div class="card card-flush">
    <div class="table-wrap">
        <table class="t t-cards">
            <thead><tr><th>Tabel</th><th>Jumlah baris</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach ($tables as $name => $count)
                <tr><td><span class="name">{{ $name }}</span></td><td>{{ number_format($count, 0, ',', '.') }}</td><td><a class="small b" href="{{ route('database.show', $name) }}">Lihat →</a></td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
