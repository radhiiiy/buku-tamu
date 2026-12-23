@extends('layouts.public')
@section('title', __('public.booking.title'))
@section('content')
@include('booking._header', ['step' => 1, 'back' => route('public.welcome')])
<h1 class="p-title">{{ __('public.booking.when') }}</h1>
<p class="p-sub">{{ __('public.booking.when_sub') }}</p>

<form id="booking-picker" method="GET" action="{{ route('public.booking.details') }}"
      data-min="{{ $min }}" data-max="{{ $max }}" data-open="{{ $open }}" data-locale="{{ app()->getLocale() === 'en' ? 'en-GB' : 'id-ID' }}"
      data-slots-url="{{ route('public.booking.slots') }}"
      data-msg-pick="{{ __('public.booking.pick_date_first') }}" data-msg-none="{{ __('public.booking.no_slots') }}"
      data-msg-loading="{{ __('public.booking.loading') }}" data-msg-fail="{{ __('public.booking.load_fail') }}">
    <div class="cal-card">
        <div class="cal-head">
            <button type="button" id="cal-prev" aria-label="{{ __('public.booking.prev_month') }}"><x-icon name="arrow-left" :size="20" /></button>
            <b id="cal-title"></b>
            <button type="button" id="cal-next" aria-label="{{ __('public.booking.next_month') }}"><x-icon name="arrow-right" :size="20" /></button>
        </div>
        <div class="cal-grid" id="cal-dow"></div>
        <div class="cal-grid" id="cal-days" role="grid"></div>
    </div>

    <h3 class="p-h3">{{ __('public.booking.pick_time') }}</h3>
    <div class="slot-grid" id="slot-grid" aria-live="polite"></div>
    <p class="muted xs" style="margin:12px 0 16px">{{ __('public.booking.tz_note', ['h' => rtrim(rtrim(number_format($duration, 1), '0'), '.')]) }}</p>

    <div class="sched-box" id="sched-box" hidden><b id="sched-date"></b><span id="sched-time"></span></div>
    <input type="hidden" name="date" id="f-date" value="{{ $date }}">
    <input type="hidden" name="time" id="f-time" value="{{ $time }}">
    <button type="submit" id="btn-next" class="btn btn-dark btn-lg btn-block" disabled>{{ __('public.booking.next') }} <x-icon name="arrow-right" :size="20" /></button>
    <p class="center muted xs" style="margin-top:14px">{{ __('public.booking.next_hint') }}</p>
</form>
@endsection
@push('scripts') <script src="{{ asset('js/booking.js') }}?v={{ filemtime(public_path('js/booking.js')) }}" defer></script> @endpush
