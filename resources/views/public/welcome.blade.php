@extends('layouts.public')
@section('content')
<div class="p-top">
    <div class="p-brand">TRIMAS VISITOR</div>
    <select class="lang" aria-label="Bahasa" onchange="location='{{ url('/bahasa') }}/'+this.value">
        <option value="id" @selected(app()->getLocale() === 'id')>ID</option>
        <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
    </select>
</div>

<section class="banner">
    <img src="{{ asset('images/mascot.png') }}" alt="{{ __('public.mascot_alt') }}" width="52" height="70">
    <div>
        <div class="eyebrow">{{ mb_strtoupper(__('public.welcome_at')) }}</div>
        <h1>{{ $office['name'] }}</h1>
        @if (filled($office['tagline'])) <p>{{ $office['tagline'] }}</p> @endif
    </div>
</section>

<section class="p-steps">
    <h2>{{ __('public.steps_title') }}</h2>
    <ul>
        @foreach ([1, 2, 3] as $i)
            <li><span class="n">{{ $i }}</span><div><b>{{ __("public.step{$i}_t") }}</b><small>{{ __("public.step{$i}_d") }}</small></div></li>
        @endforeach
    </ul>
</section>

<div class="cta-stack">
    <a class="btn btn-dark cta" href="{{ route('public.form') }}"><x-icon name="pin" :size="22" /> {{ __('public.start') }}</a>
    <div class="or"><span>{{ __('public.or') }}</span></div>
    <a class="btn btn-dark cta" href="{{ route('public.booking') }}"><x-icon name="calendar" :size="22" /> {{ __('public.book') }}</a>
</div>
<div class="p-foot">
    <span style="color:#177a52"><x-icon name="shield" :size="14" /></span> {{ __('public.privacy') }}<br>
    <a href="{{ $office['help_url'] }}" target="_blank" rel="noopener">{{ __('public.help') }}</a>
</div>
@endsection
