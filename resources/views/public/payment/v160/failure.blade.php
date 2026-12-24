@extends('layouts.v160.app')

@section('title', 'Payment Failed · ' . env('PROJECT_NAME', 'IN.iN'))

@section('page-class', 'page-payment')

@push('styles')
    @include('components.v160.page-assets')
    <link rel="stylesheet" href="{{ secure_asset('css/v160/payment.css') }}">
@endpush

@section('content')
    <div class="page page--payment">
        <x-v160.page-header />
        <div class="page__main payment__main">
            <div class="page__card payment__card">
                <span class="payment__icon payment__icon--fail"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i></span>
                <h1 class="payment__title">Payment Not Completed</h1>
                <p class="payment__text">{{ $message ?? 'Your payment was not completed. Please try again.' }}</p>
                @if($order)
                    <dl class="payment__details">
                        <div><dt>Order Number</dt><dd class="payment__mono">{{ $order->order_number }}</dd></div>
                        <div>
                            <dt>Books in this order</dt>
                            <dd>
                                @forelse($order->items as $item)
                                    <span style="display:block">{{ $item->title }} x {{ $item->quantity }}</span>
                                @empty
                                    {{ $order->book->title ?? 'N/A' }}
                                @endforelse
                            </dd>
                        </div>
                    </dl>
                @endif
                <div class="payment__actions">
                    @if($order && ($canRetry ?? false))
                        <form method="POST" action="{{ route('cart.restore', ['order' => $order->order_number]) }}">
                            @csrf
                            <button type="submit" class="page__btn page__btn--primary">
                                <i class="fa-solid fa-cart-plus" aria-hidden="true"></i> Edit cart / Add more books
                            </button>
                        </form>
                        <form method="POST" action="{{ route('payment.retry', ['order' => $order->order_number]) }}">
                            @csrf
                            <button type="submit" class="page__btn page__btn--primary">
                                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Retry payment for this order
                            </button>
                        </form>
                        <p class="payment__foot">Retry uses the original order unchanged. Editing your cart lets you add books and creates a separate order at checkout. Check with your bank first if you think you were charged.</p>
                    @endif
                    <a href="{{ route('books.index') }}" class="page__btn page__btn--ghost"><i class="fa-solid fa-book" aria-hidden="true"></i> Return to Books</a>
                    <a href="{{ route('contact') }}" class="page__btn page__btn--ghost"><i class="fa-solid fa-envelope" aria-hidden="true"></i> Need Help?</a>
                </div>
                <p class="payment__foot"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> If you were charged but didn't receive your download, please contact us.</p>
            </div>
        </div>
        <x-v160.page-footer />
    </div>
@endsection