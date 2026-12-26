@extends('layouts.v160.app')

@section('title', 'Order Status | ' . config('app.project_name', 'Arthur Mongalo Ministry'))

@section('page-class', 'page-payment')

@push('styles')
    @include('components.v160.page-assets')
    <link rel="stylesheet" href="{{ secure_asset('css/v160/payment.css') }}">
@endpush

@section('content')
    @php
        $paid = in_array($order->payment_status, ['paid', 'free'], true);
        $isFreeReq = $order->payment_status === 'free';
        $refunded = $order->payment_status === 'refunded';
        $failed = $order->payment_status === 'failed';
        $items = $order->items;
        $digitalItems = $items->filter(fn ($i) => $i->edition === 'digital' && $i->download_token);
        $hasDigital = $digitalItems->isNotEmpty() || ($items->isEmpty() && $order->isDigital() && $order->book?->book_file);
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
                    @if($refunded)
                        Refund Recorded
                    @elseif($failed)
                        Payment Not Completed
                    @elseif($isFreeReq && $hasCollectionItems)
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
                    @if($refunded)
                        Order <strong>{{ $order->order_number }}</strong> is recorded as refunded in our system. If your money has not arrived, please contact support and verify the refund directly with your payment provider.
                    @elseif($failed)
                        Payment for order <strong>{{ $order->order_number }}</strong> was not completed. Check your payment account before attempting another checkout.
                    @elseif($isFreeReq && !$hasCollectionItems)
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
                    <div><dt>{{ $paid ? 'Amount Paid' : 'Order Total' }}</dt><dd class="payment__gold">{{ $order->amount > 0 ? money($order->amount) : 'Free' }}</dd></div>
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
                    @if($order->isHardcopy() && (float) $order->shipping_fee > 0)
                        <div><dt>Shipping / Delivery</dt><dd>{{ money($order->shipping_fee) }}</dd></div>
                    @endif
                    @if($order->delivery_region)
                        <div><dt>Delivery Region</dt><dd>{{ $order->shipping_region_label }}</dd></div>
                    @endif
                    @if($order->tracking_number)
                        <div><dt>Tracking Number</dt><dd>{{ $order->tracking_number }}</dd></div>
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
                    @elseif($items->isEmpty() && $order->isDigital() && $book && $book->book_file)
                        <a href="{{ route('payment.download', $order->download_token) }}" class="page__btn page__btn--primary page__btn--block" download>
                            <i class="fa-solid fa-download" aria-hidden="true"></i> Download Book Now
                        </a>
                    @endif
                    @if($hasCollectionItems)
                        <div class="payment__notice">
                            <i class="fa-solid fa-box" aria-hidden="true"></i>
                            <span><strong>Printed Free Resources Requested:</strong> Thank you for your request. We will email you with the next collection location and time.</span>
                        </div>
                    @elseif($order->isHardcopy())
                        <div class="payment__notice">
                            <i class="fa-solid fa-truck" aria-hidden="true"></i>
                            <span><strong>Physical delivery:</strong> Your order is being handled for delivery. Check the tracking information above when available.</span>
                        </div>
                    @endif
                @else
                    <div class="payment__notice">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        @if($refunded)
                            <span>Payment is recorded as refunded. Please contact support if the provider has not returned your funds.</span>
                        @elseif($failed)
                            <span>This payment did not complete. Please contact support if your bank shows a charge.</span>
                        @elseif($hasDigital)
                            <span><strong>Digital access will be available only after payment is confirmed.</strong><br>Do not pay again until the previous attempt has been checked.</span>
                        @else
                            <span><strong>Your printed-book order is on hold until payment is confirmed.</strong><br>Do not pay again until the previous attempt has been checked.</span>
                        @endif
                    </div>
                    @if($hasDigital)
                        <span class="page__btn page__btn--ghost page__btn--block payment__disabled"><i class="fa-solid fa-download" aria-hidden="true"></i> Download Unavailable</span>
                    @endif
                    @if(($canRefreshYoco ?? false) && !$refunded && !$failed)
                        <form method="POST" action="{{ route('payment.yoco.status', ['order' => $order->order_number]) }}">
                            @csrf
                            <button type="submit" class="page__btn page__btn--primary page__btn--block">
                                <i class="fa-solid fa-rotate" aria-hidden="true"></i> Check payment status with Yoco
                            </button>
                        </form>
                        <p class="payment__info">This checks Yoco directly. It does not charge you again.</p>
                    @endif
                @endif
                <div class="payment__actions">
                    <a href="{{ route('books.index') }}" class="page__btn page__btn--ghost"><i class="fa-solid fa-book" aria-hidden="true"></i> Library</a>
                    <a href="{{ route('home') }}" class="page__btn page__btn--ghost"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
                </div>
                
                <p class="payment__foot">
                    @if($paid)
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i> Please check {{ $order->buyer_email }} for your order confirmation.
                    @elseif($refunded)
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i> A recorded refund does not itself confirm that the payment provider returned the funds.
                    @else
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i> Need assistance? Please contact us with your order number.
                    @endif
                </p>
            </div>
        </div>
        <x-v160.page-footer />
    </div>
    @if($paid)
        <script>
            try {
                if (sessionStorage.getItem('mongalo_checkout_ref_v1') === @json($order->order_number)) {
                    localStorage.removeItem('mongalo_cart_draft_v1');
                    sessionStorage.removeItem('mongalo_checkout_ref_v1');
                }
            } catch (_error) {}
        </script>
    @endif
@endsection