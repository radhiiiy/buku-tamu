@extends('layouts.public')
@section('title', __('public.booking.title'))
@section('content')
@include('booking._header', ['step' => 2, 'back' => route('public.booking', ['date' => $start->format('Y-m-d'), 'time' => $start->format('H:i')])])
<h1 class="p-title">{{ __('public.booking.details') }}</h1>
<p class="p-sub">{{ __('public.booking.details_sub') }}</p>

<div class="sched-box"><b>{{ $start->translatedFormat('l, j F Y') }}</b><span>{{ $start->format('H.i') }}–{{ $end->format('H.i') }} WIB</span></div>
@error('time') <div class="alert alert-err" role="alert">{{ $message }}</div> @enderror

<form id="booking-form" method="POST" action="{{ route('public.booking.store') }}" novalidate>
    @csrf
    <input type="hidden" name="date" value="{{ $start->format('Y-m-d') }}">
    <input type="hidden" name="time" value="{{ $start->format('H:i') }}">
    <div class="field">
        <label for="guest_name">{{ __('public.name') }} *</label>
        <input id="guest_name" name="guest_name" class="input @error('guest_name') err @enderror" value="{{ old('guest_name') }}" autocomplete="name" maxlength="120" required data-req>
        @error('guest_name') <div class="error-text">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="guest_phone">{{ __('public.phone') }} *</label>
        <input id="guest_phone" name="guest_phone" type="tel" inputmode="tel" class="input @error('guest_phone') err @enderror" value="{{ old('guest_phone') }}" placeholder="08xx xxxx xxxx" autocomplete="tel" required data-req>
        @error('guest_phone') <div class="error-text">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="guest_company">{{ __('public.company') }}</label>
        <input id="guest_company" name="guest_company" class="input" value="{{ old('guest_company') }}" maxlength="150" autocomplete="organization">
    </div>
    @include('partials.ai-suggest', ['date' => $start->format('Y-m-d'), 'time' => $start->format('H:i')])
    <div class="field">
        <label for="purpose">{{ __('public.purpose') }} *</label>
        <input id="purpose" name="purpose" type="text" class="input @error('purpose') err @enderror" value="{{ old('purpose') }}" maxlength="255" placeholder="{{ __('public.purpose_ph') }}" required data-req>
        @error('purpose') <div class="error-text">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="host_id">{{ __('public.host') }} *</label>
        <select id="host_id" name="host_id" class="input @error('host_id') err @enderror" required data-req>
            <option value="">{{ __('public.choose') }}</option>
            @foreach ($hosts as $h)
                @php $isBusy = in_array($h->id, $busy, true); @endphp
                <option value="{{ $h->id }}" @selected((string) old('host_id') === (string) $h->id && ! $isBusy) @disabled($isBusy)>{{ $h->label }}{{ $isBusy ? ' '.__('public.booking.busy') : '' }}</option>
            @endforeach
        </select>
        @error('host_id') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <label class="check" style="margin:18px 0">
        <input type="checkbox" name="consent" value="1" @checked(old('consent')) data-req>
        <span>{{ __('public.consent') }}</span>
    </label>
    @error('consent') <div class="error-text" style="margin:-10px 0 14px">{{ $message }}</div> @enderror

    <button type="submit" class="btn btn-dark btn-lg btn-block">{{ __('public.booking.confirm') }} <x-icon name="arrow-right" :size="20" /></button>
    <p class="center muted xs" style="margin-top:14px">{{ __('public.form_foot') }}</p>
</form>
@endsection
@push('scripts') <script src="{{ asset('js/booking.js') }}?v={{ filemtime(public_path('js/booking.js')) }}" defer></script><script src="{{ asset('js/ai-suggest.js') }}?v={{ filemtime(public_path('js/ai-suggest.js')) }}" defer></script> @endpush
