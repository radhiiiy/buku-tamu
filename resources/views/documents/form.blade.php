@extends('layouts.admin')
@php
    $isEdit = $document->exists;
    $incoming = $document->direction === 'masuk';
    $title = ($isEdit ? 'Ubah ' : 'Catat ').($incoming ? 'dokumen masuk' : 'dokumen keluar');
    $fields = [
        'sender' => ['Pengirim *', $incoming ? 'Nama orang / instansi pengirim' : 'Nama staf / bagian pengirim'],
        'recipient' => ['Penerima *', $incoming ? 'Ditujukan kepada siapa' : 'Nama orang / instansi tujuan'],
    ];
@endphp
@section('title', $title)
@section('crumb', $title)
@section('nav', 'documents')
@section('content')
<a class="back" href="{{ $isEdit ? route('documents.show', $document) : route('documents.index') }}"><x-icon name="arrow-left" :size="14" /> Kembali</a>
<div class="page-head"><div><h1>{{ $title }}</h1><p>Kolom bertanda * wajib diisi.</p></div></div>

<form class="card" method="POST" action="{{ $isEdit ? route('documents.update', $document) : route('documents.store') }}" style="max-width:860px" novalidate>
    @csrf
    @if ($isEdit) @method('PUT') @else <input type="hidden" name="direction" value="{{ $document->direction }}"> @endif
    <div class="form-grid">
        <div class="field"><label for="logged_at">Tanggal dan jam {{ $incoming ? 'diterima' : 'dicatat' }} *</label>
            <input id="logged_at" name="logged_at" type="datetime-local" class="input @error('logged_at') err @enderror" value="{{ old('logged_at', $document->logged_at->format('Y-m-d\TH:i')) }}" required>
            @error('logged_at')<div class="error-text">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="type">Jenis dokumen *</label>
            <input id="type" name="type" class="input @error('type') err @enderror" value="{{ old('type', $document->type) }}" maxlength="100" placeholder="Contoh: Surat, Invoice, Kontrak" required>@error('type')<div class="error-text">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="number">Nomor dokumen / surat</label>
            <input id="number" name="number" class="input @error('number') err @enderror" value="{{ old('number', $document->number) }}" maxlength="100">
            @error('number')<div class="error-text">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="subject">Perihal *</label>
            <input id="subject" name="subject" class="input @error('subject') err @enderror" value="{{ old('subject', $document->subject) }}" maxlength="255" required>
            @error('subject')<div class="error-text">{{ $message }}</div>@enderror</div>
        @foreach ($fields as $name => [$label, $placeholder])
            <div class="field"><label for="{{ $name }}">{{ $label }}</label>
                <input id="{{ $name }}" name="{{ $name }}" class="input @error($name) err @enderror" value="{{ old($name, $document->$name) }}" placeholder="{{ $placeholder }}" maxlength="150" required>
                @error($name)<div class="error-text">{{ $message }}</div>@enderror</div>
        @endforeach
        <div class="field"><label for="host_id">Penanggung jawab internal</label>
            <select id="host_id" name="host_id" class="input @error('host_id') err @enderror">
                <option value="">Tidak ada</option>
                @foreach ($hosts as $h)<option value="{{ $h->id }}" @selected((string) old('host_id', $document->host_id) === (string) $h->id)>{{ $h->label }}</option>@endforeach
            </select>@error('host_id')<div class="error-text">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="courier">{{ $incoming ? 'Diantar oleh / kurir' : 'Dikirim lewat / kurir' }}</label>
            <input id="courier" name="courier" class="input @error('courier') err @enderror" value="{{ old('courier', $document->courier) }}" maxlength="150">
            @error('courier')<div class="error-text">{{ $message }}</div>@enderror</div>
        <div class="field span2"><label for="notes">Catatan</label>
            <input id="notes" name="notes" class="input @error('notes') err @enderror" value="{{ old('notes', $document->notes) }}" maxlength="500">
            @error('notes')<div class="error-text">{{ $message }}</div>@enderror</div>
    </div>
    <div class="form-actions">
        <a class="btn" href="{{ route('documents.index') }}">Batal</a>
        <button class="btn btn-primary" type="submit">Simpan</button>
    </div>
</form>
@endsection
