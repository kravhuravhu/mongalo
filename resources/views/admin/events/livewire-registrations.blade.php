@extends('admin.layouts.admin')
@section('title', 'Registrations | ' . $event->title . ' | ' . env('PROJECT_NAME', 'The Collective'))
@section('page-title', 'Registrations ' . $event->title)
@section('breadcrumb', 'Events / Registrations')
@section('content')
    @livewire('admin.registrations-index', ['eventId' => $event->id])
@endsection
@push('styles')
    @livewireStyles
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/events.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v160/live-management.css') }}">
@endpush
@push('scripts')
    @livewireScripts
@endpush
