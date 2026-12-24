@forelse($events as $event)
    <tr>
        <td>{{ $loop->iteration }}</td>
        <td>
            <div class="events-index__title">
                <strong>{{ $event->title }}</strong>
                @if($event->description)
                    <span>{{ Str::limit($event->description, 60) }}</span>
                @endif
            </div>
        </td>
        <td>
            @php
                $nextSession = $event->is_recurring && !$event->effective_is_past ? $event->nextOccurrence() : null;
            @endphp
            <div class="events-index__date">
                @if($nextSession)
                    <strong class="events-index__date-day">Next: {{ $nextSession->format('M d, Y') }}</strong>
                    <small style="display:block;color:var(--muted)">Series began {{ $event->date->format('M d, Y') }}</small>
                @else
                    <span class="events-index__date-day">{{ $event->date->format('M d, Y') }}</span>
                    @if($event->is_recurring)
                        <small style="display:block;color:var(--muted)">Series start (no upcoming date)</small>
                    @endif
                @endif
                <span class="events-index__date-time">{{ \Carbon\Carbon::parse($event->time)->format('g:i A') }}</span>
            </div>
        </td>
        <td>
            <span class="events-index__location">
                <i class="fas fa-map-marker-alt"></i>
                {{ $event->location }}
            </span>
        </td>
        <td>
            @if($nextSession)
                @php
                    $sessionBooked = $event->registrations()
                        ->whereDate('occurrence_date', $nextSession->format('Y-m-d'))
                        ->whereNotIn('payment_status', ['failed', 'refunded', 'cancelled'])
                        ->where(function ($query) {
                            $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        })->count();
                @endphp
                <span class="events-index__registrations">
                    {{ $sessionBooked }}@if($event->capacity) / {{ $event->capacity }}@endif
                </span>
                <small style="display:block;color:var(--muted)">Next session booked</small>
                <small style="display:block;color:var(--muted)">{{ $event->registrations_count }} total in series</small>
            @else
                <span class="events-index__registrations">{{ $event->registrations_count }} @if(!$event->is_recurring && $event->capacity) / {{ $event->capacity }} @endif</span>
                @if($event->is_recurring)<small style="display:block;color:var(--muted)">Series total</small>@endif
            @endif
        </td>
        <td>
            @if($event->is_free)
                <span class="badge badge-free">Free</span>
            @else
                <span class="events-index__price">R{{ number_format($event->price ?? 0, 2) }}</span>
            @endif
        </td>
        <td>
            @if($event->effective_is_past)
                <span class="badge badge-completed">Past</span>
            @else
                <span class="badge badge-contacted">Upcoming</span>
            @endif
        </td>
        <td>
            <div class="events-index__actions">
                <a href="{{ route('admin.events.registrations', $event) }}" class="btn btn--secondary btn--sm" title="View Registrations">
                    <i class="fas fa-users"></i>
                </a>
                <a href="{{ route('admin.events.edit', $event) }}" class="btn btn--secondary btn--sm" title="Edit">
                    <i class="fas fa-edit"></i>
                </a>
                <form method="POST" action="{{ route('admin.events.destroy', $event) }}" class="delete-confirm">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--danger btn--sm" title="Delete"
                            data-title="{{ $event->title }}"
                            data-type="Event">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" style="text-align: center; color: var(--muted); padding: 48px;">
            <i class="fas fa-calendar-alt" style="font-size: 2rem; display: block; margin-bottom: 16px; opacity: 0.3;"></i>
            No events found.
        </td>
    </tr>
@endforelse