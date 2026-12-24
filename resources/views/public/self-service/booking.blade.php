@extends('layouts.v160.app')
@section('title', 'Manage Event Booking | ' . config('seo.site_name'))
@section('meta_robots', 'noindex, nofollow')
@section('page-icon', 'in')
@section('page-class', 'page-customer-service')
@push('styles')
    @include('components.v160.page-assets')
    <link rel="stylesheet" href="{{ secure_asset('css/v160/self-service.css') }}">
@endpush
@section('content')
<div class="page page--customer">
    <x-v160.page-header />
    <div class="page__main self-service">
        <p class="self-eyebrow"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Event booking</p>
        <h1>Manage your <span>booking.</span></h1>
        @if(session('success'))<div class="self-alert self-alert--success" role="status">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="self-alert self-alert--error" role="alert">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="self-alert self-alert--error" role="alert">{{ $errors->first() }}</div>@endif
        <section class="self-card self-card--full">
            <div class="self-details-head">
                <div><small>Booking reference</small><h2>{{ $registration->registration_id }}</h2></div>
                <span class="self-pill">{{ ucfirst(str_replace('_', ' ', $registration->payment_status)) }}</span>
            </div>
            <dl class="self-facts">
                <div><dt>Event</dt><dd>{{ $event->title }}</dd></div>
                <div><dt>Date</dt><dd>{{ ($registration->occurrence_date ?: $event->date)->format('d M Y') }}</dd></div>
                <div><dt>Time</dt><dd>{{ $event->time }}</dd></div>
                <div><dt>Location</dt><dd>{{ $event->location }}</dd></div>
                <div><dt>Registered</dt><dd>{{ optional($registration->created_at)->format('d M Y') }}</dd></div>
            </dl>
            @if($canManage)
                @if($rescheduleUrl && count($dates))
                    <div class="self-panel">
                        <h3>Choose another date</h3>
                        <p>Changes are available for free future bookings, subject to event capacity.</p>
                        <form method="POST" action="{{ $rescheduleUrl }}" data-self-form>
                            @csrf
                            <label for="occurrence_date">New event date</label>
                            <select id="occurrence_date" name="occurrence_date" required>
                                <option value="">Select a date</option>
                                @foreach($dates as $date)
                                    @if($registration->occurrence_date?->format('Y-m-d') !== $date->format('Y-m-d'))
                                        <option value="{{ $date->format('Y-m-d') }}">{{ $date->format('D, d M Y') }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <button type="submit" class="self-button"><span class="self-spinner" aria-hidden="true"></span><span class="self-button__text">Change booking date</span></button>
                        </form>
                    </div>
                @endif
                <div class="self-panel self-panel--danger">
                    <h3>Cancel your free booking</h3>
                    <p>This releases your place. The action cannot be undone.</p>
                    <form method="POST" action="{{ $cancelUrl }}" data-self-form data-confirm="Cancel this event booking and release your place?">
                        @csrf
                        <button class="self-button self-button--danger" type="submit"><span class="self-spinner" aria-hidden="true"></span><span class="self-button__text">Cancel booking</span></button>
                    </form>
                </div>
            @else
                <div class="self-panel"><p>Online changes are unavailable for this booking. Paid bookings, completed events, and cancelled registrations require assistance from our team.</p><a href="{{ route('contact') }}">Contact support</a></div>
            @endif
            <p class="self-note">Your access link is valid for 30 minutes. We send a branded email confirmation after a successful change.</p>
        </section>
        <a class="self-back" href="{{ route('customer.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Return to self-service</a>
    </div>
    <x-v160.page-footer />
</div>
@endsection
@push('scripts')<script src="{{ secure_asset('js/v160/self-service.js') }}" defer></script>@endpush
