@extends('admin.layouts.admin')
@section('title', 'Notification Attempts | ' . env('PROJECT_NAME', 'IN.iN'))
@section('page-title', 'Notification Attempts')
@section('breadcrumb', 'System / Notifications')
@section('content')
<div class="ops-page">
    <header class="ops-intro">
        <h1><i class="fas fa-envelope-open-text" aria-hidden="true"></i> Notification attempts</h1>
        <p>Accepted means the mail transport accepted the message. It does not confirm inbox delivery or that the message was opened. Only notification flows wired for tracking appear here.</p>
    </header>
    @unless($installed)
        <p class="ops-alert" role="alert"><i class="fas fa-database"></i> Tracking is not installed. Apply the separate Patch 17 SQL script before using this report.</p>
    @else
        <div class="ops-totals">
            <div class="ops-total"><strong>{{ number_format($totals['accepted']) }}</strong><span>Transport accepted (7 days)</span></div>
            <div class="ops-total"><strong>{{ number_format($totals['failed']) }}</strong><span>Failed to send (7 days)</span></div>
        </div>
        <form action="{{ route('admin.notifications.index') }}" method="GET" class="ops-filter">
            <label for="attempt-status">Show status</label>
            <select id="attempt-status" name="status">
                <option value="all" @selected($status === 'all')>All attempts</option>
                <option value="failed" @selected($status === 'failed')>Send failures</option>
                <option value="accepted" @selected($status === 'accepted')>Transport accepted</option>
            </select>
            <button type="submit">Filter</button>
        </form>
        <div class="ops-table-wrap">
            <table class="ops-table">
                <thead><tr><th>When</th><th>Notification</th><th>Related record</th><th>Outcome</th><th>Failure type</th></tr></thead>
                <tbody>
                    @forelse($attempts as $attempt)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($attempt->created_at)->format('d M Y H:i') }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($attempt->category)) }}</td>
                            <td>
                                @if($attempt->entity_type === 'order' && $attempt->entity_id)
                                    <a href="{{ route('admin.orders.show', $attempt->entity_id) }}">Order #{{ $attempt->entity_id }}</a>
                                @elseif($attempt->entity_type === 'event_registration')
                                    Event registration #{{ $attempt->entity_id }}
                                @else
                                    {{ $attempt->entity_type ? str_replace('_', ' ', ucfirst($attempt->entity_type)) : 'System' }} {{ $attempt->entity_id ? '#' . $attempt->entity_id : '' }}
                                @endif
                            </td>
                            <td><span class="ops-status ops-status--{{ $attempt->status }}">{{ $attempt->status === 'accepted' ? 'Transport accepted' : 'Send failed' }}</span></td>
                            <td>{{ $attempt->failure_class ?: 'None' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="ops-table__empty">No notification attempts match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="ops-pagination">{{ $attempts->links() }}</div>
        <p class="ops-footnote"><i class="fas fa-info-circle" aria-hidden="true"></i> No email addresses, message bodies, access links or tokens are stored. Failure entries are for investigation; this page does not automatically resend messages.</p>
    @endunless
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ secure_asset('css/admin/v160/operations.css') }}">@endpush
