@extends('admin.layouts.admin')

@section('title', 'Orders | ' . env('PROJECT_NAME', 'The Collective'))
@section('page-title', 'Orders')
@section('breadcrumb', 'Manage Orders')

@section('content')
    @livewire('admin.orders-index')
@endsection

@push('styles')
    @livewireStyles
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/orders.css') }}">
    <style>
        .orders-index__filters button.orders-index__filter { background: transparent; cursor: pointer; }
        .orders-index__filters button.orders-index__filter--active { background: var(--gold); }
        .orders-index__filters button.orders-index__filter--clear { background: rgba(220, 53, 69, 0.08); }
        .orders-index__filters button.orders-index__filter:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }
    </style>
@endpush

@push('scripts')
    @livewireScripts
@endpush
