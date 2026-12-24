<?php

namespace Tests\Feature;

use App\Mail\CustomerAccessLink;
use App\Services\NotificationAttemptTracker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class NotificationAttemptTrackerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('notification_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('category', 60);
            $table->string('entity_type', 40)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('status');
            $table->string('failure_class')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notification_attempts');
        parent::tearDown();
    }

    private function mailable(): CustomerAccessLink
    {
        return new CustomerAccessLink('order', 'Example', 'ORDER-TEST', 'https://example.test/secure?token=secret');
    }

    public function test_records_mailer_acceptance_without_storing_private_details(): void
    {
        Mail::fake();
        app(NotificationAttemptTracker::class)->send(
            'private@example.test', $this->mailable(), 'customer_order_link', 'order', 32
        );

        Mail::assertSent(CustomerAccessLink::class);
        $attempt = DB::table('notification_attempts')->first();
        $this->assertSame('accepted', $attempt->status);
        $this->assertSame('customer_order_link', $attempt->category);
        $this->assertSame('order', $attempt->entity_type);
        $this->assertSame(32, $attempt->entity_id);
        $this->assertNull($attempt->failure_class);
        $this->assertStringNotContainsString('private@example.test', json_encode($attempt));
        $this->assertStringNotContainsString('token=secret', json_encode($attempt));
        $this->assertSame('emails.customer.access-link', $this->mailable()->content()->view);
    }

    public function test_send_failure_is_recorded_and_propagates_to_existing_caller(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('smtp-password=secret'));
        try {
            app(NotificationAttemptTracker::class)->send(
                'private@example.test', $this->mailable(), 'customer_order_link', 'order', 33
            );
            $this->fail('Expected transport exception');
        } catch (RuntimeException $exception) {
            $this->assertSame('smtp-password=secret', $exception->getMessage());
        }
        $attempt = DB::table('notification_attempts')->first();
        $this->assertSame('failed', $attempt->status);
        $this->assertSame('RuntimeException', $attempt->failure_class);
        $this->assertStringNotContainsString('smtp-password', json_encode($attempt));
    }
}
