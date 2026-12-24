@extends('admin.layouts.admin')
@section('title', 'My Work Queues | ' . env('PROJECT_NAME', 'IN.iN'))
@section('page-title', 'My Work Queues')
@section('breadcrumb', 'Overview / Work Queues')
@section('content')
<div class="ops-page">
    <header class="ops-intro">
        <h1><i class="fas fa-clipboard-list" aria-hidden="true"></i> Your work queues</h1>
        <p>These are the areas assigned to your administrative role. For other tasks, contact a super admin.</p>
    </header>
    @livewire('admin.operations-pulse')
</div>
@endsection
@push('styles')
@livewireStyles
<link rel="stylesheet" href="{{ secure_asset('css/admin/v160/operations.css') }}">
@endpush
@push('scripts')
@livewireScripts
@endpush
