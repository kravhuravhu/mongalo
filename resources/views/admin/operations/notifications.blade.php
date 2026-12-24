@extends('admin.layouts.admin')
@section('title', 'Notification Attempts | ' . env('PROJECT_NAME', 'IN.iN'))
@section('page-title', 'Notification Attempts')
@section('breadcrumb', 'Settings / Notifications')
@section('content')
<div class="ops-page">
    <header class="ops-intro">
        <h1><i class="fas fa-envelope-open-text" aria-hidden="true"></i> Notification attempts</h1>
        <p>Accepted means the mail transport accepted the message. It does not confirm inbox delivery or that the message was opened. Only notification flows wired for tracking appear here.</p>
    </header>
    @livewire('admin.notification-feed')
</div>
@endsection
@push('styles')
@livewireStyles
<link rel="stylesheet" href="{{ secure_asset('css/admin/v160/operations.css') }}">
@endpush
@push('scripts')
@livewireScripts
@endpush
