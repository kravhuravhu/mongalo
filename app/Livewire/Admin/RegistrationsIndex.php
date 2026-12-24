<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\AdminRealtimeSession;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/** Read-only booking list with per-occurrence active capacity snapshots. */
class RegistrationsIndex extends Component
{
    use WithPagination;

    #[Locked]
    public int $eventId;
    public string $search = '';
    public string $status = 'all';
    public string $occurrence = 'all';

    private const STATUSES = ['all', 'pending', 'paid', 'free', 'failed', 'refunded', 'cancelled'];

    public function boot(): void
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.events.registrations');
    }

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
    }

    public function updatedSearch(): void
    {
        $this->search = mb_substr(trim($this->search), 0, 100);
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, self::STATUSES, true) ? $status : 'all';
        $this->resetPage();
    }

    public function setOccurrence(string $date): void
    {
        $event = Event::findOrFail($this->eventId);
        $this->occurrence = $date === 'all' || $date === 'none'
            ? $date
            : ($this->validOccurrence($event, $date) ? $date : 'all');
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->status = 'all';
        $this->occurrence = 'all';
        $this->resetPage();
    }

    private function validOccurrence(Event $event, string $date): bool
    {
        if (!$event->is_recurring || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return checkdate($month, $day, $year) && $event->isOccurrence($date);
    }

    public function render(): View
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.events.registrations');
        $event = Event::findOrFail($this->eventId);
        $query = EventRegistration::query()->where('event_id', $event->id);
        $search = mb_substr(trim($this->search), 0, 100);
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('registration_id', 'like', $like);
            });
        }
        $status = in_array($this->status, self::STATUSES, true) ? $this->status : 'all';
        if ($status !== 'all') {
            $query->where('payment_status', $status);
        }
        $occurrence = $this->occurrence;
        if ($occurrence === 'none') {
            $query->whereNull('occurrence_date');
        } elseif ($this->validOccurrence($event, $occurrence)) {
            $query->whereDate('occurrence_date', $occurrence);
        }
        $registrations = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25);

        // The same active-status and expiry rules used by the booking service.
        $active = EventRegistration::query()->where('event_id', $event->id)
            ->whereNotIn('payment_status', ['failed', 'refunded', 'cancelled'])
            ->where(function ($builder) {
                $builder->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
        $allCount = EventRegistration::where('event_id', $event->id)->count();
        $activeTotal = (clone $active)->count();
        $activeSingle = (clone $active)->whereNull('occurrence_date')->count();
        $bookedByDate = (clone $active)->whereNotNull('occurrence_date')
            ->selectRaw('DATE(occurrence_date) as booked_date, COUNT(*) as booked')
            ->groupByRaw('DATE(occurrence_date)')->pluck('booked', 'booked_date')->all();
        $dates = [];
        if ($event->is_recurring) {
            foreach ($event->occurrencesFrom(Carbon::today(), 8) as $day) {
                $date = $day->format('Y-m-d');
                $booked = (int) ($bookedByDate[$date] ?? 0);
                $dates[] = [
                    'date' => $date,
                    'label' => $day->format('D, d M Y'),
                    'booked' => $booked,
                    'available' => $event->capacity ? max(0, $event->capacity - $booked) : null,
                ];
            }
        }

        return view('livewire.admin.registrations-index', compact(
            'event', 'registrations', 'allCount', 'activeTotal', 'activeSingle', 'dates', 'status'
        ));
    }
}
