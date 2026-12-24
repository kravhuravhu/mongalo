<section wire:poll.15s.visible>
    @unless($installed)
        <p class="ops-alert" role="alert"><i class="fas fa-database"></i> Tracking is not installed. Apply the separate Patch 17 SQL script before using this report.</p>
    @else
        <div class="ops-totals">
            <div class="ops-total"><strong>{{ number_format($totals['accepted']) }}</strong><span>Transport accepted (7 days)</span></div>
            <div class="ops-total"><strong>{{ number_format($totals['failed']) }}</strong><span>Failed to send (7 days)</span></div>
        </div>
        <div class="ops-filter">
            <label for="attempt-status">Show status</label>
            <select id="attempt-status" wire:model.change.live="status">
                <option value="all">All attempts</option>
                <option value="failed">Send failures</option>
                <option value="accepted">Transport accepted</option>
            </select>
            <span wire:loading role="status">Refreshing...</span>
        </div>
        <div class="ops-table-wrap">
            <table class="ops-table">
                <thead><tr><th>When</th><th>Notification</th><th>Related record</th><th>Outcome</th><th>Failure type</th></tr></thead>
                <tbody>
                    @forelse($attempts as $attempt)
                        <tr wire:key="notification-{{ $attempt->id }}">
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
        <p class="ops-footnote"><i class="fas fa-info-circle" aria-hidden="true"></i> Updates every 15 seconds while visible. Transport accepted is not inbox delivery. No recipient addresses, email bodies, links or tokens are stored. Failure entries are for investigation and are not resent automatically.</p>
    @endunless
</section>
