@extends('layouts.public')
@section('title', __('public.booking.done_title'))
@section('no-chat', '1')
@section('content')
@include('booking._header', ['step' => 3, 'back' => route('public.welcome')])
<div class="success-ring" style="margin-top:6px"><i><x-icon name="check" :size="30" /></i></div>
<h1 class="p-title center" style="font-size:25px">{{ __('public.booking.done_title') }}</h1>
<p class="center muted" style="margin-top:8px">{{ __('public.booking.done_sub', ['name' => explode(' ', $booking->guest_name)[0]]) }}</p>

<div class="receipt">
    <div class="xs muted b">{{ __('public.booking.code') }}</div>
    <div class="code">#{{ $booking->code }}</div>
    <x-pill :status="$booking->status" :label="__('public.booking.status.'.$booking->status)" />
    <div class="sched-box" style="margin:16px 0 14px"><b>{{ $booking->starts_at->translatedFormat('l, j F Y') }}</b><span>{{ $booking->time_range }}</span></div>
    <dl class="rcpt-list">
        <dt>{{ __('public.booking.visitor') }}</dt><dd>{{ $booking->guest_name }}</dd>
        @if ($booking->guest_company)<dt>{{ __('public.booking.company') }}</dt><dd>{{ $booking->guest_company }}</dd>@endif
        <dt>{{ __('public.booking.meeting') }}</dt><dd>{{ $booking->host->label }}</dd>
        <dt>{{ __('public.booking.purpose') }}</dt><dd>{{ $booking->purpose }}</dd>
    </dl>
</div>

<div class="notice-p">
    <div><b>{{ __('public.booking.day_title') }}</b><small>{{ __('public.booking.day_text') }}</small></div>
</div>

<a class="btn btn-dark btn-lg" href="{{ route('public.welcome') }}">{{ __('public.back_home') }} <x-icon name="arrow-right" :size="20" /></a>
<div class="p-foot">{{ __('public.booking.keep') }}</div>
@endsection
