<?php

namespace Tests\Feature;

use App\Mail\CustomerAccessLink;
use App\Mail\CustomerBookingCancelled;
use App\Mail\EventRegistrationConfirmation;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Setting;
use App\Services\EventBookingService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerSelfServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.rate_limits.enabled', false);
        Mail::fake();

        // Every rendered page loads settings through SettingsServiceProvider.
        // Keep this test fixture independent of production migrations.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->timestamps();
        });
        Setting::flushCache();

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('payment_status');
            $table->string('fulfillment_status')->nullable();
            $table->string('delivery_type')->nullable();
            $table->string('tracking_number')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('batch_notified_at')->nullable();
            $table->unsignedBigInteger('collection_batch_id')->nullable();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id');
            $table->string('title');
            $table->integer('quantity');
            $table->timestamps();
        });
        Schema::create('collection_batches', function (Blueprint $table) {
            $table->id();
            $table->string('location');
            $table->date('collection_date')->nullable();
            $table->string('collection_time');
            $table->timestamps();
        });
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->date('date');
            $table->time('time');
            $table->string('location');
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
            $table->string('registration_id')->unique();
            $table->string('payment_status');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach (['event_registrations', 'events', 'collection_batches', 'order_items', 'orders', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        Setting::flushCache();
        parent::tearDown();
    }

    private function event(array $options = []): Event
    {
        return Event::create(array_merge([
            'title' => 'Community Meeting', 'slug' => 'community-meeting-'.uniqid(),
            'date' => Carbon::today()->addDays(3)->format('Y-m-d'),
            'time' => '12:00:00', 'location' => 'Community Centre',
            'is_free' => true, 'capacity' => 1, 'recurrence' => 'none',
        ], $options));
    }

    private function booking(Event $event, string $email, ?string $date = null, string $status = 'free'): EventRegistration
    {
        return EventRegistration::create([
            'event_id' => $event->id, 'name' => 'Test Attendee', 'email' => $email,
            'phone' => '+27820000000', 'registration_id' => 'RE'.uniqid(),
            'payment_status' => $status, 'occurrence_date' => $date,
        ]);
    }

    private function signed(string $route, EventRegistration $booking): string
    {
        return URL::temporarySignedRoute($route, now()->addMinutes(30), ['registration' => $booking->id]);
    }

    public function test_order_lookup_requires_matching_email_and_signed_view(): void
    {
        $orderId = DB::table('orders')->insertGetId([
            'order_number' => 'ORD-2026-ABC12345', 'buyer_name' => 'Customer',
            'buyer_email' => 'customer@example.com', 'payment_status' => 'paid',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('customer.order.request'), [
            'reference' => 'ORD-2026-ABC12345', 'email' => 'wrong@example.com',
        ])->assertSessionHas('success');
        Mail::assertNothingSent();

        $this->post(route('customer.order.request'), [
            'reference' => 'ORD-2026-ABC12345', 'email' => 'CUSTOMER@example.com',
        ])->assertSessionHas('success');
        Mail::assertSent(CustomerAccessLink::class, function (CustomerAccessLink $mail) {
            return $mail->kind === 'order'
                && str_contains($mail->accessUrl, 'signature=')
                && $mail->content()->view === 'emails.customer.access-link';
        });
        $this->get(route('customer.order.view', ['order' => $orderId]))->assertForbidden();
        $valid = URL::temporarySignedRoute('customer.order.view', now()->addMinutes(30), ['order' => $orderId]);
        $this->get($valid)->assertOk()->assertSee('ORD-2026-ABC12345');
    }

    public function test_unknown_booking_details_never_trigger_an_email(): void
    {
        $this->post(route('customer.booking.request'), [
            'reference' => 'RE-NOT-FOUND', 'email' => 'unknown@example.com',
        ])->assertSessionHas('success');
        Mail::assertNothingSent();
    }

    public function test_free_booking_cancellation_releases_capacity_and_uses_branded_mail(): void
    {
        $event = $this->event();
        $booking = $this->booking($event, 'one@example.com');
        $this->get($this->signed('customer.booking.view', $booking))->assertOk();
        $this->post($this->signed('customer.booking.cancel', $booking))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('cancelled', $booking->fresh()->payment_status);
        Mail::assertSent(CustomerBookingCancelled::class, function (CustomerBookingCancelled $mail) {
            return $mail->content()->view === 'emails.customer.booking-cancelled';
        });

        $next = app(EventBookingService::class)->register(
            $event->id, 'Second', 'second@example.com', '+27820000000', null
        );
        $this->assertArrayHasKey('registration', $next);
    }

    public function test_paid_booking_cannot_be_cancelled_online(): void
    {
        $event = $this->event(['is_free' => false, 'price' => 100]);
        $booking = $this->booking($event, 'payer@example.com', null, 'paid');
        $this->post($this->signed('customer.booking.cancel', $booking))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('paid', $booking->fresh()->payment_status);
        Mail::assertNothingSent();
    }

    public function test_recurring_rescheduling_respects_capacity(): void
    {
        $firstDate = Carbon::today()->addDays(3);
        $event = $this->event([
            'date' => $firstDate->format('Y-m-d'), 'recurrence' => 'weekly',
        ]);
        $first = $firstDate->format('Y-m-d');
        $second = $firstDate->copy()->addWeek()->format('Y-m-d');
        $third = $firstDate->copy()->addWeeks(2)->format('Y-m-d');
        $booking = $this->booking($event, 'one@example.com', $first);
        $this->booking($event, 'two@example.com', $second);

        $this->post($this->signed('customer.booking.reschedule', $booking), [
            'occurrence_date' => $second,
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame($first, $booking->fresh()->occurrence_date->format('Y-m-d'));

        $this->post($this->signed('customer.booking.reschedule', $booking), [
            'occurrence_date' => $third,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame($third, $booking->fresh()->occurrence_date->format('Y-m-d'));
        Mail::assertSent(EventRegistrationConfirmation::class);
    }

    public function test_branded_emails_and_existing_layout_are_present(): void
    {
        $this->assertTrue(view()->exists('emails.customer.access-link'));
        $this->assertTrue(view()->exists('emails.customer.booking-cancelled'));
        $this->assertTrue(view()->exists('emails.layouts.email'));
        $this->assertTrue(view()->exists('emails.event-registration'));
    }
}
