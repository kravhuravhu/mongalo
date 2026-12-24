<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\BookingMailEvent;
use App\Support\CsvExportSafety;
use Tests\TestCase;

class ReleaseHardeningTest extends TestCase
{
    public function test_csv_cell_neutralizes_spreadsheet_formulas_and_prefix_bypasses(): void
    {
        foreach (['=1+1', '+SUM(A1:A2)', '-1+2', '@SUM(1,2)', '  =HYPERLINK("url")', "\t=1+1", "\rHello"] as $danger) {
            $this->assertSame("'" . $danger, CsvExportSafety::neutralize($danger));
        }
    }

    public function test_csv_cell_preserves_ordinary_data_and_numeric_values(): void
    {
        $this->assertSame('Example Person', CsvExportSafety::neutralize('Example Person'));
        $this->assertSame('member@example.com', CsvExportSafety::neutralize('member@example.com'));
        $this->assertSame('123.50', CsvExportSafety::neutralize('123.50'));
        $this->assertSame(120, CsvExportSafety::neutralize(120));
        $this->assertSame(null, CsvExportSafety::neutralize(null));
    }

    public function test_recurring_resend_uses_booked_date_without_mutating_event(): void
    {
        $event = new Event();
        $event->id = 42;
        $event->date = '2027-01-03';
        $event->recurrence = 'weekly';
        $registration = new EventRegistration();
        $registration->occurrence_date = '2027-01-10';
        $registration->setRelation('event', $event);

        $mailEvent = BookingMailEvent::forRegistration($registration);
        $this->assertNotSame($event, $mailEvent);
        $this->assertSame(42, $mailEvent->id);
        $this->assertSame('2027-01-10', $mailEvent->date->format('Y-m-d'));
        $this->assertSame('2027-01-03', $event->date->format('Y-m-d'));
    }

    public function test_single_event_resend_reuses_original_event(): void
    {
        $event = new Event();
        $event->date = '2027-01-03';
        $event->recurrence = 'none';
        $registration = new EventRegistration();
        $registration->setRelation('event', $event);
        $this->assertSame($event, BookingMailEvent::forRegistration($registration));
    }
}
