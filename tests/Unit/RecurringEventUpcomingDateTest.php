<?php

namespace Tests\Unit;

use App\Models\Event;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class RecurringEventUpcomingDateTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_weekly_series_uses_next_occurrence_instead_of_original_start(): void
    {
        Carbon::setTestNow('2026-12-24 10:00:00');
        $event = new Event();
        $event->forceFill([
            'date' => '2026-12-01',
            'recurrence' => 'weekly',
            'recurrence_interval' => 1,
            'recurrence_weekdays' => [Carbon::SATURDAY],
            'recurrence_ends_on' => '2027-02-01',
            'is_past' => false,
        ]);

        $this->assertSame('2026-12-26', $event->nextOccurrence()?->format('Y-m-d'));
        $this->assertSame('2026-12-01', $event->date->format('Y-m-d'));
    }

    public function test_series_without_future_occurrence_is_not_listed_as_a_future_session(): void
    {
        Carbon::setTestNow('2026-12-24 10:00:00');
        $event = new Event();
        $event->forceFill([
            'date' => '2026-12-01',
            'recurrence' => 'weekly',
            'recurrence_interval' => 1,
            'recurrence_weekdays' => [Carbon::SATURDAY],
            'recurrence_ends_on' => '2026-12-21',
            'is_past' => false,
        ]);

        $this->assertNull($event->nextOccurrence());
    }
}
