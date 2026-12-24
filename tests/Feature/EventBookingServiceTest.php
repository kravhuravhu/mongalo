<?php

namespace Tests\Feature;

use App\Mail\AdminEventRegistration;
use App\Mail\EventRegistrationConfirmation;
use App\Models\Event;
use App\Services\EventBookingService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventBookingServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->date('date');
            $table->time('time');
            $table->integer('capacity')->nullable();
            $table->boolean('is_past')->default(false);
            $table->boolean('is_free')->default(true);
            $table->decimal('price', 10, 2)->default(0);
            $table->string('recurrence')->default('none');
            $table->integer('recurrence_interval')->default(1);
            $table->json('recurrence_weekdays')->nullable();
            $table->date('recurrence_ends_on')->nullable();
            $table->timestamps();
        });
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id');
            $table->date('occurrence_date')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('registration_id');
            $table->string('payment_status')->default('pending');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');
        parent::tearDown();
    }

    private function event(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'title' => 'Community Gathering',
            'slug' => 'gathering-'.uniqid(),
            'date' => Carbon::today()->addDays(3)->format('Y-m-d'),
            'time' => '12:00:00',
            'capacity' => 1,
            'is_free' => true,
            'recurrence' => 'none',
        ], $overrides));
    }

    private function book(Event $event, string $email, ?string $date = null): array
    {
        return app(EventBookingService::class)->register(
            $event->id, 'Person', $email, '+27820000000', $date
        );
    }

    public function test_duplicate_is_reported_before_capacity_without_revealing_personal_data(): void
    {
        $event = $this->event();
        $first = $this->book($event, 'Person@Example.com');
        $this->assertArrayHasKey('registration', $first);

        $duplicate = $this->book($event, 'person@example.com');
        $this->assertSame(409, $duplicate['status']);
        $this->assertTrue($duplicate['existing']);
        $this->assertArrayNotHasKey('registration', $duplicate);
        $this->assertArrayNotHasKey('registration_id', $duplicate);
        $this->assertArrayNotHasKey('phone', $duplicate);

        $full = $this->book($event, 'other@example.com');
        $this->assertSame(422, $full['status']);
    }

    public function test_failed_or_expired_registrations_release_the_place(): void
    {
        $event = $this->event();
        $first = $this->book($event, 'one@example.com')['registration'];
        $first->payment_status = 'failed';
        $first->save();
        $second = $this->book($event, 'one@example.com')['registration'];
        $this->assertNotSame($first->id, $second->id);

        $second->expires_at = now()->subMinute();
        $second->save();
        $third = $this->book($event, 'other@example.com');
        $this->assertArrayHasKey('registration', $third);
    }

    public function test_recurring_occurrences_have_separate_capacity(): void
    {
        $day = Carbon::today()->addDays(2);
        $event = $this->event([
            'date' => $day->format('Y-m-d'),
            'recurrence' => 'weekly',
            'recurrence_interval' => 1,
        ]);
        $firstDate = $day->format('Y-m-d');
        $nextDate = $day->copy()->addWeek()->format('Y-m-d');

        $this->assertArrayHasKey('registration', $this->book($event, 'one@example.com', $firstDate));
        $this->assertArrayHasKey('registration', $this->book($event, 'two@example.com', $nextDate));
        $this->assertSame(409, $this->book($event, 'one@example.com', $firstDate)['status']);
        $this->assertSame(422, $this->book($event, 'three@example.com', $firstDate)['status']);
        $this->assertSame(422, $this->book($event, 'three@example.com', $nextDate)['status']);
        $this->assertSame(422, $this->book($event, 'four@example.com', $day->copy()->addDay()->format('Y-m-d'))['status']);
    }

    public function test_past_events_do_not_accept_new_registrations(): void
    {
        $event = $this->event(['date' => Carbon::yesterday()->format('Y-m-d')]);
        $this->assertSame(422, $this->book($event, 'one@example.com')['status']);
    }

    public function test_customer_and_admin_emails_keep_their_branded_templates(): void
    {
        $event = $this->event();
        $registration = $this->book($event, 'one@example.com')['registration'];
        $customer = new EventRegistrationConfirmation($registration, $event);
        $admin = new AdminEventRegistration($registration, $event);

        $this->assertSame('emails.event-registration', $customer->content()->view);
        $this->assertSame('emails.admin.event-registration', $admin->content()->view);
        $this->assertTrue(view()->exists('emails.event-registration'));
        $this->assertTrue(view()->exists('emails.admin.event-registration'));
        $this->assertTrue(view()->exists('emails.layouts.email'));
    }

}
