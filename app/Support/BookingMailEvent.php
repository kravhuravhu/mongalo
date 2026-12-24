<?php

namespace App\Support;

use App\Models\Event;
use App\Models\EventRegistration;

/** Snapshot the booked occurrence for the existing branded confirmation email. */
final class BookingMailEvent
{
    public static function forRegistration(EventRegistration $booking): Event
    {
        $event = $booking->event;
        if (!$event->is_recurring || $booking->occurrence_date === null) {
            return $event;
        }

        $mailEvent = $event->replicate();
        $mailEvent->id = $event->id;
        $mailEvent->date = $booking->occurrence_date;
        return $mailEvent;
    }
}
