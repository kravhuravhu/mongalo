<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class CustomerBookingManagement
{
    /**
     * Only free bookings can be managed without a staff payment review.
     * Lock the parent event before changing a booking to serialize against
     * EventBookingService::register and avoid capacity races.
     */
    public function cancel(int $registrationId): array
    {
        return $this->withLockedBooking($registrationId, function (Event $event, EventRegistration $booking) {
            if (!$this->canManage($event, $booking)) {
                return ['error' => 'This booking cannot be cancelled online. Contact support for assistance.'];
            }

            $booking->payment_status = 'cancelled';
            $booking->save();
            return ['registration' => $booking, 'event' => $event];
        });
    }

    public function reschedule(int $registrationId, string $requestedDate): array
    {
        return $this->withLockedBooking($registrationId, function (Event $event, EventRegistration $booking) use ($requestedDate) {
            if (!$this->canManage($event, $booking) || !$event->is_recurring) {
                return ['error' => 'This booking cannot be rescheduled online. Contact support for assistance.'];
            }
            $day = Carbon::createFromFormat('!Y-m-d', $requestedDate);
            if (!$day || $day->startOfDay()->lte(Carbon::today()) || !$event->isOccurrence($requestedDate)) {
                return ['error' => 'Select an upcoming event date.'];
            }
            if ($booking->occurrence_date?->format('Y-m-d') === $requestedDate) {
                return ['error' => 'Choose a different event date.'];
            }

            if ($event->capacity !== null && $event->capacity > 0) {
                $occupied = EventRegistration::query()
                    ->where('event_id', $event->id)
                    ->whereDate('occurrence_date', $requestedDate)
                    ->whereNotIn('payment_status', ['failed', 'refunded', 'cancelled'])
                    ->where(function ($query) {
                        $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })->count();
                if ($occupied >= $event->capacity) {
                    return ['error' => 'That date is fully booked. Choose another available date.'];
                }
            }

            $booking->occurrence_date = $requestedDate;
            $booking->save();
            return ['registration' => $booking, 'event' => $event];
        });
    }

    public function canManage(Event $event, EventRegistration $booking): bool
    {
        if (!$event->is_free || $event->effective_is_past || $booking->payment_status !== 'free') {
            return false;
        }
        $date = $booking->occurrence_date ?: $event->date;
        return $date !== null && $date->copy()->startOfDay()->gt(Carbon::today());
    }

    private function withLockedBooking(int $registrationId, callable $action): array
    {
        return DB::transaction(function () use ($registrationId, $action) {
            $snapshot = EventRegistration::findOrFail($registrationId);
            $event = Event::query()->whereKey($snapshot->event_id)->lockForUpdate()->firstOrFail();
            $booking = EventRegistration::query()->whereKey($registrationId)->lockForUpdate()->firstOrFail();
            return $action($event, $booking);
        }, 3);
    }
}
