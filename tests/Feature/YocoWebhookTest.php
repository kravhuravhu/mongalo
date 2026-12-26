<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class YocoWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('payment.yoco.active', true);
        config()->set('payment.yoco.secret_key', 'sk_test_this-is-only-a-test-key');
        config()->set('payment.yoco.webhook_secret', 'whsec_'.base64_encode('test-signing-key'));
        config()->set('payment.currency', 'ZAR');
        Mail::fake();

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->timestamps();
        });
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('book_id')->nullable();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->decimal('amount', 10, 2);
            $table->string('payment_status');
            $table->string('payment_method');
            $table->string('transaction_id')->nullable();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('book_id')->nullable();
            $table->string('title');
            $table->string('edition')->default('digital');
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });
        Schema::create('notification_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('status');
            $table->string('failure_class')->nullable();
            $table->timestamps();
        });
        Setting::flushCache();
        DB::table('orders')->insert([
            'order_number' => 'ORD-TEST-YOCO',
            'buyer_name' => 'Buyer', 'buyer_email' => 'buyer@example.test',
            'amount' => 80.50, 'payment_status' => 'pending',
            'payment_method' => 'yoco', 'transaction_id' => 'ch_test123',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['notification_attempts', 'order_items', 'orders', 'books', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function sendEvent(bool $signed = true): \Illuminate\Testing\TestResponse
    {
        $body = json_encode([
            'id' => 'evt-test', 'type' => 'payment.succeeded',
            'payload' => ['metadata' => ['checkoutId' => 'ch_test123']],
        ]);
        $timestamp = (string) time();
        $signature = base64_encode(hash_hmac('sha256',
            'evt-test.'.$timestamp.'.'.$body, 'test-signing-key', true));
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if ($signed) {
            $headers += [
                'HTTP_WEBHOOK_ID' => 'evt-test',
                'HTTP_WEBHOOK_TIMESTAMP' => $timestamp,
                'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$signature,
            ];
        }
        return $this->call('POST', route('payment.yoco.webhook'), [], [], [], $headers, $body);
    }

    private function fakeCheckout(int $amount = 8050): void
    {
        Http::fake(['https://payments.yoco.com/*' => Http::response([
            'id' => 'ch_test123', 'status' => 'completed',
            'amount' => $amount, 'currency' => 'ZAR',
            'externalId' => 'ORD-TEST-YOCO', 'paymentId' => 'p_test',
        ], 200)]);
    }

    public function test_unsigned_webhook_cannot_mark_order_paid(): void
    {
        $this->fakeCheckout();
        $this->sendEvent(false)->assertUnauthorized();
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-TEST-YOCO', 'payment_status' => 'pending']);
        Http::assertNothingSent();
    }

    public function test_signed_webhook_confirms_exact_checkout_and_is_idempotent(): void
    {
        $this->fakeCheckout();
        $this->sendEvent()->assertOk();
        $this->sendEvent()->assertOk();
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-TEST-YOCO', 'payment_status' => 'paid']);
        Mail::assertSent(OrderConfirmation::class, 1);
    }

    public function test_mismatched_amount_never_marks_order_paid(): void
    {
        $this->fakeCheckout(9000);
        $this->sendEvent()->assertStatus(400);
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-TEST-YOCO', 'payment_status' => 'pending']);
        Mail::assertNothingSent();
    }

    public function test_browser_return_confirms_provider_payment_without_waiting_for_webhook(): void
    {
        $this->fakeCheckout();
        $this->withSession(['payment_order_number' => 'ORD-TEST-YOCO'])
            ->get(route('payment.return', ['gateway' => 'yoco']))
            ->assertRedirect(route('payment.success', ['order' => 'ORD-TEST-YOCO']));
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-TEST-YOCO', 'payment_status' => 'paid']);
        Mail::assertSent(OrderConfirmation::class, 1);
        $this->sendEvent()->assertOk();
        Mail::assertSent(OrderConfirmation::class, 1);
    }

    public function test_unconfirmed_return_leaves_order_pending(): void
    {
        Http::fake(['https://payments.yoco.com/*' => Http::response([
            'id' => 'ch_test123', 'status' => 'processing',
            'amount' => 8050, 'currency' => 'ZAR', 'externalId' => 'ORD-TEST-YOCO',
        ], 200)]);
        $this->withSession(['payment_order_number' => 'ORD-TEST-YOCO'])
            ->get(route('payment.return', ['gateway' => 'yoco']))
            ->assertRedirect(route('payment.success', ['order' => 'ORD-TEST-YOCO']));
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-TEST-YOCO', 'payment_status' => 'pending']);
        Mail::assertNothingSent();
    }

    public function test_recheck_requires_same_session_and_valid_provider_amount(): void
    {
        $this->post(route('payment.yoco.status', ['order' => 'ORD-TEST-YOCO']))->assertForbidden();
        Http::assertNothingSent();
        $this->fakeCheckout(9000);
        $this->withSession(['payment_order_number' => 'ORD-TEST-YOCO'])
            ->post(route('payment.yoco.status', ['order' => 'ORD-TEST-YOCO']))
            ->assertRedirect(route('payment.success', ['order' => 'ORD-TEST-YOCO']));
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-TEST-YOCO', 'payment_status' => 'pending']);
        Mail::assertNothingSent();
    }

    public function test_recheck_confirms_when_provider_later_completes(): void
    {
        $this->fakeCheckout();
        $this->withSession(['payment_order_number' => 'ORD-TEST-YOCO'])
            ->post(route('payment.yoco.status', ['order' => 'ORD-TEST-YOCO']))
            ->assertRedirect(route('payment.success', ['order' => 'ORD-TEST-YOCO']));
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-TEST-YOCO', 'payment_status' => 'paid']);
        Mail::assertSent(OrderConfirmation::class, 1);
    }
}
