@extends('admin.layouts.admin')
@section('title', 'Free Book Collections | ' . env('PROJECT_NAME', 'The Collective'))
@section('page-title', 'Free Book Collections')
@section('breadcrumb', 'Orders / Free Collections')
@section('content')
    @if($errors->any())
        <p class="flash-message flash-message--error" role="alert">{{ $errors->first() }}</p>
    @endif
    @livewire('admin.collections-index')
@endsection
@push('styles')
    @livewireStyles
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/orders.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v160/live-management.css') }}">
@endpush
@push('scripts')
    @livewireScripts
@endpush
