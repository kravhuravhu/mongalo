@extends('admin.layouts.admin')

@section('title', 'Orders | ' . env('PROJECT_NAME', 'The Collective'))
@section('page-title', 'Orders')
@section('breadcrumb', 'Manage Orders')

@section('content')

<div class="orders-index">
    {{-- ─── HEADER ─── --}}
    <div class="orders-index__header">
        <div class="orders-index__search">
            <div class="orders-index__search-form">
                <i class="fas fa-search"></i>
                <input type="text"
                    id="ordersSearchInput"
                    placeholder="Search by order number, name or email..."
                    value="{{ request('search') }}"
                    autocomplete="off">
                <span class="admin-search-spinner" id="ordersSearchSpinner"></span>
                <button class="btn btn--secondary btn--sm" id="ordersSearchClear" style="display: {{ request('search') ? 'inline-flex' : 'none' }};">
                    <i class="fas fa-times"></i> Clear
                </button>
            </div>
            <span class="orders-index__search-hint">
                <i class="fas fa-keyboard"></i> Type to search · <kbd>Ctrl</kbd>+<kbd>/</kbd> to focus · <kbd>Esc</kbd> to clear
            </span>
        </div>
        <div class="orders-index__actions">
            <a href="{{ route('admin.orders.collections') }}" class="btn btn--primary">
                <i class="fas fa-box-open"></i> Free Collections ({{ $awaitingCollectionCount ?? 0 }})
            </a>
            <a href="{{ route('admin.export.orders') }}" class="btn btn--success">
                <i class="fas fa-download"></i> Export CSV
            </a>
        </div>
    </div>

    {{-- ─── STATS ─── --}}
    <div class="orders-index__stats">
        <div class="orders-index__stat">
            <span class="orders-index__stat-number">{{ $totalOrders }}</span>
            <span class="orders-index__stat-label">Total Orders</span>
        </div>
        <div class="orders-index__stat">
            <span class="orders-index__stat-number">R{{ number_format($totalRevenue, 2) }}</span>
            <span class="orders-index__stat-label">Total Revenue</span>
        </div>
        <div class="orders-index__stat orders-index__stat--pending">
            <span class="orders-index__stat-number">{{ $pendingCount }}</span>
            <span class="orders-index__stat-label">Pending</span>
        </div>
        <div class="orders-index__stat orders-index__stat--paid">
            <span class="orders-index__stat-number">{{ $paidCount }}</span>
            <span class="orders-index__stat-label">Paid</span>
        </div>
        <div class="orders-index__stat orders-index__stat--failed">
            <span class="orders-index__stat-number">{{ $failedCount }}</span>
            <span class="orders-index__stat-label">Failed</span>
        </div>
        <div class="orders-index__stat orders-index__stat--refunded">
            <span class="orders-index__stat-number">{{ $refundedCount }}</span>
            <span class="orders-index__stat-label">Refunded</span>
        </div>
        <div class="orders-index__stat orders-index__stat--awaiting-shipment">
            <span class="orders-index__stat-number">{{ $awaitingShipmentCount }}</span>
            <span class="orders-index__stat-label">Awaiting Shipment</span>
        </div>
    </div>

    {{-- ─── FILTERS ─── --}}
    <div class="orders-index__filters">
        <a href="{{ route('admin.orders.index') }}"
           class="orders-index__filter {{ !request('status') ? 'orders-index__filter--active' : '' }}">
            All
        </a>
        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}"
           class="orders-index__filter {{ request('status') === 'pending' ? 'orders-index__filter--active' : '' }}">
            Pending
        </a>
        <a href="{{ route('admin.orders.index', ['status' => 'paid']) }}"
           class="orders-index__filter {{ request('status') === 'paid' ? 'orders-index__filter--active' : '' }}">
            Paid
        </a>
        <a href="{{ route('admin.orders.index', ['status' => 'failed']) }}"
           class="orders-index__filter {{ request('status') === 'failed' ? 'orders-index__filter--active' : '' }}">
            Failed
        </a>
        <a href="{{ route('admin.orders.index', ['status' => 'refunded']) }}"
           class="orders-index__filter {{ request('status') === 'refunded' ? 'orders-index__filter--active' : '' }}">
            Refunded
        </a>
        <a href="{{ route('admin.orders.index', ['delivery' => 'hardcopy']) }}"
           class="orders-index__filter {{ request('delivery') === 'hardcopy' ? 'orders-index__filter--active' : '' }}">
            Hard copy
        </a>
        <a href="{{ route('admin.orders.index', ['fulfillment' => 'awaiting_shipment']) }}"
           class="orders-index__filter {{ request('fulfillment') === 'awaiting_shipment' ? 'orders-index__filter--active' : '' }}">
            Awaiting shipment
        </a>
        <a href="{{ route('admin.orders.index', ['type' => 'free_request']) }}"
           class="orders-index__filter {{ request('type') === 'free_request' ? 'orders-index__filter--active' : '' }}">
            Free Requests
        </a>
        <a href="{{ route('admin.orders.index', ['fulfillment' => 'awaiting_collection']) }}"
           class="orders-index__filter {{ request('fulfillment') === 'awaiting_collection' ? 'orders-index__filter--active' : '' }}">
            Awaiting collection
        </a>

        @if(request('status') || request('search') || request('delivery') || request('fulfillment') || request('type'))
            <a href="{{ route('admin.orders.index') }}" class="orders-index__filter orders-index__filter--clear">
                <i class="fas fa-times"></i> Clear Filters
            </a>
        @endif
    </div>

    {{-- ─── ORDERS TABLE ─── --}}
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Order Number</th>
                    <th>Book</th>
                    <th>Delivery Type</th>
                    <th>Buyer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th style="width: 100px;">Actions</th>
                </tr>
            </thead>
            <tbody id="ordersSearchResults">
                @include('admin.orders._table')
            </tbody>
        </table>
    </div>

    {{-- ─── PAGINATION ─── --}}
    <div class="pagination-container" id="ordersPagination">
        @if($orders->hasPages())
            {{ $orders->links() }}
        @endif
    </div>
</div>

@endsection

@push('styles')
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/orders.css') }}">
@endpush