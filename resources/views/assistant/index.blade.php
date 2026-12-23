@extends('layouts.admin')
@section('title', 'Tanya data')
@section('crumb', 'Tanya data')
@section('nav', 'assistant')
@section('content')
    <div class="cb-page">
        <header class="cb-head">
            <span class="cb-avatar"><x-icon name="bot" :size="22" /></span>
            <div class="cb-who"><b>TRIMAS Data Assistant</b>
                <div class="cb-meta"><small>Tanya data kunjungan, booking &amp; dokumen</small><span
                        class="cb-online">{{ $aiEnabled ? 'AI aktif' : 'Mode aturan' }}</span></div>
            </div>
        </header>

        <div class="cb-body" role="log" aria-live="polite">
            <div class="cb-msg cb-bot">Halo {{ auth()->user()->name }}! Tanyakan apa saja soal data kunjungan, booking, atau
                dokumen. Nomor WhatsApp tamu tidak pernah saya tampilkan.</div>

            @if ($errors->has('q'))
                <div class="cb-msg cb-bot cb-err">Pertanyaan maksimal 300 karakter.</div>
            @endif

            @if ($result)
                <div class="cb-msg cb-user">{{ $result['question'] }}</div>
                <div class="cb-msg cb-bot {{ $result['rows'] ? 'cb-wide' : '' }}">
                    <div>{{ $result['answer'] }}</div>
                    @if ($result['note'])
                        <div class="cb-sub">{{ $result['note'] }}</div>
                    @endif
                    @if ($result['rows'])
                        <div class="cb-table">
                            <table class="t">
                                <thead>
                                    <tr>
                                        @foreach ($result['columns'] as $c)
                                            <th>{{ $c }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($result['rows'] as $row)
                                        <tr>
                                            @foreach ($row as $i => $cell)
                                                <td class="{{ $i === 0 ? 'b' : 'muted' }}">{{ $cell }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    <details class="cb-how">
                        <summary>Cara pertanyaan ini dibaca</summary>
                        <p>{{ $result['interpretation'] }}</p>
                        <p class="cb-sub">
                            @if ($result['source'] === 'ai')
                                Dibaca oleh AI ({{ $aiModel }}). Hanya teks pertanyaan yang dikirim ke AI, bukan data
                                tamu atau isi buku dokumen. Angka dihitung oleh sistem.
                            @else
                                Dibaca dengan aturan
                                sederhana{{ $aiEnabled ? ' (AI sedang tidak tersedia)' : ' (AI belum diaktifkan)' }}. Bila
                                kurang pas, sebut periode dan nama dengan jelas.
                            @endif
                        </p>
                    </details>
                </div>
            @endif
        </div>

        <div class="cb-chips cb-chips-wrap">
            @foreach ($examples as $ex)
                <a class="cb-chip" href="{{ route('assistant', ['q' => $ex]) }}">{{ $ex }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('assistant') }}" class="cb-form">
            <input type="text" name="q" value="{{ $q }}" maxlength="300"
                placeholder="Contoh: berapa tamu dari PT Maju bulan ini?" aria-label="Pertanyaan" autocomplete="off">
            <button type="submit" class="cb-send" aria-label="Tanya"><x-icon name="send" :size="19" /></button>
        </form>
    </div>
@endsection
