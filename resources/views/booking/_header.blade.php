<div class="p-back">
    <a class="sq" href="{{ $back }}" aria-label="Kembali"><x-icon name="arrow-left" /></a>
    <b>{{ __('public.booking.title') }}</b>
    <a class="help" href="{{ $office['help_url'] }}" target="_blank" rel="noopener" aria-label="Bantuan"><x-icon name="help" :size="22" /></a>
</div>
<ol class="step-tabs" aria-label="Langkah">
    @foreach ([1, 2, 3] as $i)
        <li class="{{ $step === $i ? 'on' : '' }}" @if ($step === $i) aria-current="step" @endif>{{ __("public.booking.step{$i}") }}</li>
    @endforeach
</ol>
