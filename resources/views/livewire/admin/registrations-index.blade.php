<div class="events-registrations live-ops" wire:poll.25s.visible>
    <header class="events-registrations__header">
        <a href="{{ route('admin.events.index') }}" class="btn btn--secondary">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Events
        </a>
        <div class="events-registrations__stats">
            <span class="events-registrations__stat"><i class="fas fa-users" aria-hidden="true"></i>
                {{ $allCount }} total, {{ $activeTotal }} active registrations
            </span>
            <span class="events-registrations__stat"><i class="fas fa-calendar" aria-hidden="true"></i>
                {{ $event->date?->format('d M Y') ?? 'Date TBD' }}
            </span>
            <span class="events-registrations__stat">{{ $event->location ?? 'Location TBD' }}</span>
            <a href="{{ route('admin.export.registrations', ['event_id' => $event->id]) }}"
                class="btn btn--success btn--sm"><i class="fas fa-download" aria-hidden="true"></i> Export CSV</a>
        </div>
    </header>

    @if($event->is_recurring)
        <section class="live-ops__occurrences" aria-label="Upcoming occurrence availability">
            <strong>Seats by upcoming occurrence</strong>
            <p class="live-ops__help">Counts exclude cancelled, failed, refunded and expired registrations.</p>
            <div class="live-ops__dates">
                @foreach($dates as $date)
                    <button type="button" class="live-ops__date {{ $occurrence === $date['date'] ? 'live-ops__date--active' : '' }}"
                        wire:click="setOccurrence('{{ $date['date'] }}')" aria-pressed="{{ $occurrence === $date['date'] ? 'true' : 'false' }}">
                        <span>{{ $date['label'] }}</span>
                        <strong>{{ $date['booked'] }}{{ $event->capacity ? ' / ' . $event->capacity : ' booked' }}</strong>
                        @if($date['available'] !== null)
                            <small>{{ $date['available'] }} seats available</small>
                        @endif
                    </button>
                @endforeach
            </div>
        </section>
    @else
        <p class="live-ops__help">Seats occupied: <strong>{{ $activeSingle }}{{ $event->capacity ? ' / ' . $event->capacity : '' }}</strong></p>
    @endif

    <div class="live-ops__filters">
        <label class="live-ops__field">Search registrations
            <input type="search" wire:model.live.debounce.500ms="search" maxlength="100"
                placeholder="Name, email or registration ID" autocomplete="off">
        </label>
        <label class="live-ops__field">Payment status
            <select wire:model.change.live="status">
                @foreach(['all' => 'All statuses', 'pending' => 'Pending', 'paid' => 'Paid', 'free' => 'Free', 'cancelled' => 'Cancelled', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="button" class="btn btn--secondary btn--sm" wire:click="setOccurrence('all')">
            All dates
        </button>
        <button type="button" class="btn btn--secondary btn--sm" wire:click="clearFilters">
            Clear filters
        </button>
    </div>
    <div class="live-ops__feedback" wire:loading.delay
        wire:target="search,status,setOccurrence,clearFilters,nextPage,previousPage,gotoPage"
        role="status">Updating registrations...</div>
    <p class="live-ops__help" aria-live="polite">
        {{ $registrations->total() }} matching registrations. Updates every 25 seconds while visible.
    </p>
    <div class="table-wrap" role="region" aria-label="Event registration table" tabindex="0">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Registration ID</th>
                <th>Occurrence</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($registrations as $registration)
                    @php
                        $activePending = $registration->payment_status === 'pending'
                            && (!$registration->expires_at || \Carbon\Carbon::parse($registration->expires_at)->isFuture());
                    @endphp
                    <tr wire:key="registration-{{ $registration->id }}">
                        <td>{{ $registrations->firstItem() + $loop->index }}</td>
                        <td><strong>{{ $registration->name }}</strong></td>
                        <td><a href="mailto:{{ $registration->email }}">{{ $registration->email }}</a></td>
                        <td>{{ $registration->phone }}</td>
                        <td><code>{{ $registration->registration_id }}</code></td>
                        <td>{{ $registration->occurrence_date?->format('d M Y') ?? ($event->date?->format('d M Y') ?? 'Unassigned') }}</td>
                        <td><span class="badge badge-{{ $registration->payment_status ?? 'pending' }}">
                            {{ ucfirst($registration->payment_status ?? 'pending') }}</span></td>
                        <td>{{ $registration->created_at?->format('d M Y H:i') }}</td>
                        <td>
                            <div class="registrations-actions">
                                @if($activePending)
                                    <form method="POST" action="{{ route('admin.events.registrations.update', $registration) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="status" value="{{ $event->is_free ? 'free' : 'paid' }}">
                                        <button type="submit" class="btn btn--success btn--sm">
                                            {{ $event->is_free ? 'Confirm free' : 'Mark paid' }}
                                        </button>
                                    </form>
                                @endif
                                @if($activePending || $registration->payment_status === 'free')
                                    <form method="POST" action="{{ route('admin.events.registrations.resend', $registration) }}">
                                        @csrf
                                        <button type="submit" class="btn btn--secondary btn--sm">Resend email</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="live-ops__empty">No registrations match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-container">{{ $registrations->links() }}</div>
    <p class="live-ops__help">Status changes and confirmation emails use the existing protected admin actions.
        Cancelled, failed and expired bookings cannot be reactivated from this screen.</p>
</div>
