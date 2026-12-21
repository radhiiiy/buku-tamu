@extends('layouts.admin')
@section('title', $document->code)
@section('crumb', 'Detail dokumen')
@section('nav', 'documents')
@php $incoming = $document->direction === 'masuk'; @endphp
@section('content')
<a class="back" href="{{ route('documents.index') }}"><x-icon name="arrow-left" :size="14" /> Buku dokumen</a>
<div class="page-head">
    <div><h1>{{ $document->code }}</h1><p>{{ \App\Models\Document::DIRECTIONS[$document->direction] }}</p></div>
    <div class="actions">
        <a class="btn" href="{{ route('documents.edit', $document) }}">Ubah</a>
        @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Hapus catatan dokumen ini?')">
                @csrf @method('DELETE')<button class="btn btn-danger-link" type="submit">Hapus</button>
            </form>
        @endif
    </div>
</div>

<div class="grid-main" style="grid-template-columns:1fr 330px">
    <div class="card">
        <x-pill :status="$document->status" :label="$document->status_label" />
        @foreach ([
            'Perihal' => $document->subject,
            'Jenis' => $document->type,
            'Nomor' => $document->number,
            'Pengirim' => $document->sender,
            'Penerima' => $document->recipient,
            'Penanggung jawab' => $document->host?->name,
            'Kurir' => $document->courier,
            'Dicatat untuk' => $document->logged_at->translatedFormat('d M Y').' · '.$document->logged_at->format('H.i').' WIB',
            'Petugas pencatat' => $document->creator?->name,
            'Catatan' => $document->notes,
        ] as $label => $value)
            <div class="sum-row"><span>{{ $label }}</span><b>{{ $value ?: '—' }}</b></div>
        @endforeach
        @if ($document->isCompleted())
            <div class="sum-row"><span>{{ $incoming ? 'Diserahkan pada' : 'Dikirim pada' }}</span><b>{{ $document->completed_at->translatedFormat('d M Y') }} · {{ $document->completed_at->format('H.i') }} WIB</b></div>
            <div class="sum-row"><span>Keterangan</span><b>{{ $document->completed_note }}</b></div>
        @endif
    </div>

    @unless ($document->isCompleted())
        <form class="card" method="POST" action="{{ route('documents.complete', $document) }}">
            @csrf
            <h2>{{ $incoming ? 'Serahkan dokumen' : 'Tandai terkirim' }}</h2>
            <div class="field"><label for="completed_note">{{ $incoming ? 'Diterima oleh *' : 'Nomor resi / dibawa oleh *' }}</label>
                <input id="completed_note" name="completed_note" class="input @error('completed_note') err @enderror" value="{{ old('completed_note') }}" maxlength="255" required>
                @error('completed_note')<div class="error-text">{{ $message }}</div>@enderror</div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">{{ $incoming ? 'Sudah diserahkan' : 'Sudah dikirim' }}</button></div>
        </form>
    @endunless
</div>
@endsection
