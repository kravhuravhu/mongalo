@extends('layouts.v160.app')
@section('title', 'Manage Orders and Bookings | ' . config('seo.site_name'))
@section('meta_description', 'Request a secure email link to see an order or manage an event booking.')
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
        <p class="self-eyebrow"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Secure self-service</p>
        <h1>Manage your <span>orders and bookings.</span></h1>
        <p class="self-intro">Enter the reference number and email address used when ordering or registering. If the details match, we will email a private link valid for 30 minutes.</p>
        @if($errors->any())<div class="self-alert self-alert--error" role="alert">{{ $errors->first() }}</div>@endif
        @if(session('success'))<div class="self-alert self-alert--success" role="status">{{ session('success') }}</div>@endif
        <div class="self-grid">
            <section class="self-card">
                <div class="self-card__icon"><i class="fa-solid fa-box" aria-hidden="true"></i></div>
                <h2>Track an order</h2>
                <p>View payment state, shipping progress, collection arrangements and recorded updates.</p>
                <form method="POST" action="{{ route('customer.order.request') }}" data-self-form>
                    @csrf
                    <label for="order_reference">Order reference</label>
                    <input id="order_reference" name="reference" value="{{ old('reference') }}" placeholder="ORD-2026-XXXXXXXX" maxlength="90" required autocomplete="off">
                    <label for="order_email">Email used for the order</label>
                    <input id="order_email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" maxlength="255" required autocomplete="email">
                    <button class="self-button" type="submit"><span class="self-spinner" aria-hidden="true"></span><span class="self-button__text">Email my order link</span></button>
                </form>
            </section>
            <section class="self-card">
                <div class="self-card__icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></div>
                <h2>Manage an event booking</h2>
                <p>Check booking details. Free bookings can be cancelled or moved to an available future event date.</p>
                <form method="POST" action="{{ route('customer.booking.request') }}" data-self-form>
                    @csrf
                    <label for="booking_reference">Registration reference</label>
                    <input id="booking_reference" name="reference" placeholder="RE2026-XXXXXXXX" maxlength="90" required autocomplete="off">
                    <label for="booking_email">Email used for registration</label>
                    <input id="booking_email" type="email" name="email" placeholder="you@example.com" maxlength="255" required autocomplete="email">
                    <button class="self-button" type="submit"><span class="self-spinner" aria-hidden="true"></span><span class="self-button__text">Email my booking link</span></button>
                </form>
            </section>
        </div>
        <p class="self-note"><i class="fa-solid fa-lock" aria-hidden="true"></i> We do not display accounts or personal details from reference numbers alone. For paid booking changes, please <a href="{{ route('contact') }}">contact support</a>.</p>
    </div>
    <x-v160.page-footer />
</div>
@endsection
@push('scripts')<script src="{{ secure_asset('js/v160/self-service.js') }}" defer></script>@endpush
