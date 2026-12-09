@extends('layouts.v160.app')

@section('title', 'Order Confirmed · ' . env('PROJECT_NAME', 'The Collective'))

@section('page-class', 'page-payment')

@push('styles')
    @include('components.v160.page-assets')
    <link rel="stylesheet" href="{{ secure_asset('css/v160/payment.css') }}">
@endpush

@section('content')
    @php
        $paid = in_array($order->payment_status, ['paid', 'free'], true);
        $isFreeReq = $order->payment_status === 'free';
        $items = $order->items;
        $digitalItems = $items->filter(fn ($i) => $i->edition === 'digital' && $i->download_token);
        $hasCollectionItems = $items->contains(fn ($i) => $i->is_free && $i->edition === 'hardcopy');
    @endphp
    <div class="page page--payment">
        <x-v160.page-header />
        <div class="page__main payment__main">
            <div class="page__card payment__card">
                {{-- ─── ICON ─── --}}
                <span class="payment__icon {{ $paid ? 'payment__icon--ok' : 'payment__icon--wait' }}">
                    <i class="fa-solid {{ $paid ? 'fa-circle-check' : 'fa-clock' }}" aria-hidden="true"></i>
                </span>

                <h1 class="payment__title">
                    @if($isFreeReq && $hasCollectionItems)
                        Request Confirmed
                    @elseif($isFreeReq)
                        Your Free Resources
                    @elseif($paid)
                        Payment Successful
                    @else
                        Payment Processing
                    @endif
                </h1>
                <p class="payment__text">
                    @if($isFreeReq && !$hasCollectionItems)
                        Thank you! Your free resources are ready to download below.
                    @elseif($isFreeReq)
                        Thank you for your request! We have received your free resource selection and <strong>will get back to you with the next collection details</strong>.
                    @elseif($paid)
                        Your order <strong>{{ $order->order_number }}</strong> is complete.
                    @else
                        Your payment for <strong>{{ $book->title ?? $order->order_number }}</strong> is being processed.
                        @if(session('info'))
                            <br><span class="payment__info">{{ session('info') }}</span>
                        @endif
                    @endif
                </p>

                {{-- ─── ORDER DETAILS ─── --}}
                <dl class="payment__details">
                    <div><dt>Order Number</dt><dd class="payment__mono">{{ $order->order_number }}</dd></div>
                    <div><dt>Amount Paid</dt><dd class="payment__gold">{{ $order->amount > 0 ? money($order->amount) : 'Free' }}</dd></div>
                    <div><dt>Status</dt><dd><span class="payment__badge {{ $paid ? 'payment__badge--ok' : 'payment__badge--wait' }}">{{ ucfirst($order->payment_status) }}</span></dd></div>
                    @if($items->isNotEmpty())
                        @foreach($items as $item)
                            <div>
                                <dt>{{ $item->title }} ({{ ucfirst($item->edition) }} &times; {{ $item->quantity }})</dt>
                                <dd>{{ $item->is_free ? 'Free' : money($item->unit_price * $item->quantity) }}</dd>
                            </div>
                        @endforeach
                    @elseif($book)
                        <div><dt>Book</dt><dd>{{ $book->title }}</dd></div>
                    @endif
                    @if($order->collection_location)
                        <div><dt>Your Area</dt><dd>{{ $order->collection_location }}</dd></div>
                    @endif
                </dl>

                {{-- ─── DOWNLOAD (ONLY IF PAID) ─── --}}
                @if($paid)
                    @if($digitalItems->isNotEmpty())
                        @foreach($digitalItems as $dItem)
                            <a href="{{ route('payment.download', $dItem->download_token) }}" class="page__btn page__btn--primary page__btn--block" download>
                                <i class="fa-solid fa-download" aria-hidden="true"></i> Download {{ $dItem->title }}
                            </a>
                        @endforeach
                    @elseif($book && $book->book_file)
                        <a href="{{ route('payment.download', $order->download_token) }}" class="page__btn page__btn--primary page__btn--block" download>
                            <i class="fa-solid fa-download" aria-hidden="true"></i> Download Book Now
                        </a>
                    @endif
                    @if($hasCollectionItems)
                        <div class="payment__notice">
                            <i class="fa-solid fa-box" aria-hidden="true"></i>
                            <span><strong>Printed Free Resources Requested:</strong> Thank you for your request. We will email you with the next collection location and time.</span>
                        </div>
                    @endif
                @else
                    <div class="payment__notice">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        <span><strong>Your download will be available once payment is confirmed.</strong><br>You will receive an email confirmation shortly.</span>
                    </div>
                    <span class="page__btn page__btn--ghost page__btn--block payment__disabled"><i class="fa-solid fa-download" aria-hidden="true"></i> Download Unavailable</span>
                @endif
                <div class="payment__actions">
                    <a href="{{ route('books.index') }}" class="page__btn page__btn--ghost"><i class="fa-solid fa-book" aria-hidden="true"></i> Library</a>
                    <a href="{{ route('home') }}" class="page__btn page__btn--ghost"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
                </div>
                
                <p class="payment__foot">
                    @if($paid)
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i> A confirmation email has been sent to {{ $order->buyer_email }}
                    @else
                        <i class="fa-solid fa-rotate" aria-hidden="true"></i> If you don't receive a confirmation email within 10 minutes, please contact us.
                    @endif
                </p>
            </div>
        </div>
        <x-v160.page-footer />
    </div>
@endsection