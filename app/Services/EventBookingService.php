<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class EventBookingService
{
    /**
     * Reserve a place in a single transaction.
     * The events row is the shared lock for all occurrence dates of this event.
     * The production database must use transactional row locks (MySQL InnoDB).
     */
    public function register(
        int $eventId,
        string $name,
        string $email,
        string $phone,
        ?string $requestedOccurrence = null
    ): array {
        $email = strtolower(trim($email));

        return DB::transaction(function () use ($eventId, $name, $email, $phone, $requestedOccurrence) {
            $event = Event::query()->whereKey($eventId)->lockForUpdate()->firstOrFail();
            if ($event->effective_is_past) {
                return $this->error('Registration for this event has closed.');
            }

            $occurrence = null;
            if ($event->is_recurring) {
                $occurrence = $requestedOccurrence ?: optional($event->nextOccurrence())->format('Y-m-d');
                if (!$occurrence || Carbon::parse($occurrence)->startOfDay()->lt(Carbon::today())
                    || !$event->isOccurrence($occurrence)) {
                    return $this->error('Please choose a valid upcoming date for this event.');
                }
            } elseif ($requestedOccurrence !== null && $requestedOccurrence !== '') {
                return $this->error('This event does not have multiple dates.');
            }

            // Match both duplicate detection and seat counting to the same active set.
            // Expired, failed and refunded reservations do not hold a place.
            $active = $this->activeRegistrations($event->id, $occurrence);
            $duplicate = (clone $active)->whereRaw('LOWER(email) = ?', [$email])->exists();
            if ($duplicate) {
                return $this->error('You are already registered for this event. Check your confirmation email.', 409, true);
            }

            if ($event->capacity !== null && $event->capacity > 0
                && (clone $active)->count() >= $event->capacity) {
                return $this->error('Sorry, this event has reached full capacity.');
            }

            $registration = EventRegistration::create([
                'event_id' => $event->id,
                'occurrence_date' => $occurrence,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'registration_id' => EventRegistration::generateRegistrationId(),
                'payment_status' => $event->is_free ? 'free' : 'pending',
            ]);

            return compact('event', 'registration', 'occurrence');
        }, 3);
    }

    private function activeRegistrations(int $eventId, ?string $occurrence): Builder
    {
        $query = EventRegistration::query()
            ->where('event_id', $eventId)
            ->whereNotIn('payment_status', ['failed', 'refunded', 'cancelled'])
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });

        // The date cast may persist a midnight timestamp on SQLite.
        // Compare calendar dates so occupied seats count on both SQLite and MySQL.
        return $occurrence === null
            ? $query->whereNull('occurrence_date')
            : $query->whereDate('occurrence_date', $occurrence);
    }

    private function error(string $message, int $status = 422, bool $existing = false): array
    {
        // Never expose another registrant's name, phone or booking reference.
        return ['error' => $message, 'status' => $status, 'existing' => $existing];
    }
}
