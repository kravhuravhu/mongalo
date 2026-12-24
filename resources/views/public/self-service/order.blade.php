@extends('layouts.v160.app')
@section('title', 'Order Status | ' . config('seo.site_name'))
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
        <p class="self-eyebrow"><i class="fa-solid fa-box" aria-hidden="true"></i> Order tracking</p>
        <h1>Your order <span>status.</span></h1>
        <p class="self-intro">This private view is available only through the temporary link sent to your email.</p>
        <section class="self-card self-card--full">
            <div class="self-details-head">
                <div><small>Order reference</small><h2>{{ $order->order_number }}</h2></div>
                <span class="self-pill">{{ ucfirst(str_replace('_', ' ', $order->payment_status ?: 'pending')) }}</span>
            </div>
            <dl class="self-facts">
                <div><dt>Fulfillment</dt><dd>{{ ucfirst(str_replace('_', ' ', $order->fulfillment_status ?: 'pending')) }}</dd></div>
                <div><dt>Delivery method</dt><dd>{{ ucfirst(str_replace('_', ' ', $order->delivery_type ?: 'not set')) }}</dd></div>
                <div><dt>Ordered</dt><dd>{{ optional($order->created_at)->format('d M Y') ?: 'Not available' }}</dd></div>
                @if($order->tracking_number)<div><dt>Tracking reference</dt><dd>{{ $order->tracking_number }}</dd></div>@endif
            </dl>
            @if($order->items->isNotEmpty())
                <h3>Items</h3>
                <ul class="self-items">
                    @foreach($order->items as $item)<li><span>{{ $item->title }}</span><strong>&times; {{ $item->quantity }}</strong></li>@endforeach
                </ul>
            @endif
            @if($order->collectionBatch)
                <h3>Collection arrangements</h3>
                <dl class="self-facts">
                    <div><dt>Location</dt><dd>{{ $order->collectionBatch->location }}</dd></div>
                    <div><dt>Date</dt><dd>{{ optional($order->collectionBatch->collection_date)->format('d M Y') ?: 'To be confirmed' }}</dd></div>
                    <div><dt>Time</dt><dd>{{ $order->collectionBatch->collection_time }}</dd></div>
                </dl>
            @endif
            <h3>Recorded milestones</h3>
            <ol class="self-timeline">
                <li><i class="fa-solid fa-check" aria-hidden="true"></i> Order recorded {{ optional($order->created_at)->format('d M Y') }}</li>
                @if($order->batch_notified_at)<li><i class="fa-solid fa-box-open" aria-hidden="true"></i> Collection instructions prepared {{ $order->batch_notified_at->format('d M Y') }}</li>@endif
                @if($order->shipped_at)<li><i class="fa-solid fa-truck" aria-hidden="true"></i> Dispatched {{ $order->shipped_at->format('d M Y') }}</li>@endif
                @if($order->delivered_at)<li><i class="fa-solid fa-check-double" aria-hidden="true"></i> Fulfilled {{ $order->delivered_at->format('d M Y') }}</li>@endif
            </ol>
            <p class="self-note">These milestones reflect saved order states and do not confirm email delivery. For a refreshed status, request a new secure link.</p>
        </section>
        <a class="self-back" href="{{ route('customer.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Return to self-service</a>
    </div>
    <x-v160.page-footer />
</div>
@endsection
