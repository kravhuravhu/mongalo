<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderRefundReconciliationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('refunds.enabled', true);
        config()->set('refunds.payfast.merchant_id', '10004002');
        config()->set('refunds.payfast.passphrase', 'example-test-only');
        config()->set('refunds.payfast.sandbox', false);
        config()->set('payment.yoco.active', true);
        config()->set('payment.yoco.secret_key', 'sk_test_local-synthetic-value');
        config()->set('payment.yoco.webhook_secret', 'whsec_'.base64_encode('test-signing-key'));
        config()->set('payment.currency', 'ZAR');

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('payment_method');
            $table->string('payment_status');
            $table->string('transaction_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });
        Schema::create('refund_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('provider', 16);
            $table->string('provider_event_id', 128);
            $table->string('source', 24);
            $table->unsignedBigInteger('amount_cents');
            $table->timestamp('verified_at');
            $table->timestamps();
            $table->unique(['provider', 'provider_event_id']);
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['refund_reconciliations', 'orders', 'settings'] as $name) {
            Schema::dropIfExists($name);
        }
        parent::tearDown();
    }

    private function order(string $gateway = 'yoco'): Order
    {
        $reference = $gateway === 'yoco' ? 'ch_abc123' : '123456789';
        $id = DB::table('orders')->insertGetId([
            'order_number' => 'ORD-REFUND-TEST',
            'payment_method' => $gateway,
            'payment_status' => 'paid',
            'transaction_id' => $reference,
            'amount' => 80.50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return Order::findOrFail($id);
    }

    private function fakeCheckout(): void
    {
        Http::fake(['https://payments.yoco.com/api/checkouts/*' => Http::response([
            'id' => 'ch_abc123', 'status' => 'completed', 'amount' => 8050,
            'currency' => 'ZAR', 'externalId' => 'ORD-REFUND-TEST', 'paymentId' => 'p_abc',
        ], 200)]);
    }

    private function refundWebhook(int $amount, string $eventId = 'evt_refund_1',
        bool $signed = true, string $currency = 'ZAR', ?int $remaining = null): \Illuminate\Testing\TestResponse
    {
        $payload = [
            'amount' => $amount, 'status' => 'succeeded', 'type' => 'refund',
            'mode' => 'test', 'currency' => $currency,
            'metadata' => ['checkoutId' => 'ch_abc123'],
        ];
        if ($remaining !== null) {
            $payload['refundableAmount'] = $remaining;
        }
        $body = json_encode([
            'id' => $eventId, 'type' => 'refund.succeeded', 'payload' => $payload,
        ], JSON_THROW_ON_ERROR);
        $timestamp = (string) time();
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if ($signed) {
            $signature = base64_encode(hash_hmac('sha256',
                $eventId.'.'.$timestamp.'.'.$body, 'test-signing-key', true));
            $headers += [
                'HTTP_WEBHOOK_ID' => $eventId,
                'HTTP_WEBHOOK_TIMESTAMP' => $timestamp,
                'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$signature,
            ];
        }
        return $this->call('POST', route('payment.yoco.webhook'), [], [], [], $headers, $body);
    }

    public function test_signed_full_yoco_refund_is_reconciled_once(): void
    {
        $order = $this->order();
        $this->fakeCheckout();
        $this->refundWebhook(8050)->assertOk();
        $this->refundWebhook(8050)->assertOk();
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 1);
        $this->assertDatabaseHas('refund_reconciliations', [
            'order_id' => $order->id, 'source' => 'signed_webhook', 'amount_cents' => 8050,
        ]);
    }

    public function test_partial_refund_does_not_block_entire_order_until_full_total_verified(): void
    {
        $order = $this->order();
        $this->fakeCheckout();
        $this->refundWebhook(1000, 'evt_part_1', true, 'ZAR', 7050)->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->refundWebhook(7050, 'evt_part_2', true, 'ZAR', 0)->assertOk();
        $this->refundWebhook(1000, 'evt_part_1', true, 'ZAR', 7050)->assertOk();
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 2);
    }

    public function test_partial_refund_replayed_with_a_new_event_id_is_rejected(): void
    {
        $order = $this->order();
        $this->fakeCheckout();
        $this->refundWebhook(1000, 'evt_part_1', true, 'ZAR', 7050)->assertOk();
        $this->refundWebhook(1000, 'evt_part_duplicate', true, 'ZAR', 7050)->assertStatus(503);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 1);
    }

    public function test_unsigned_and_currency_mismatched_refunds_do_not_change_orders(): void
    {
        $order = $this->order();
        $this->fakeCheckout();
        $this->refundWebhook(8050, 'evt_unsigned', false)->assertUnauthorized();
        $this->refundWebhook(8050, 'evt_wrong_currency', true, 'USD')->assertStatus(503);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 0);
        Http::assertNothingSent();
    }

    public function test_mismatched_checkout_amount_cannot_confirm_refund(): void
    {
        $order = $this->order();
        Http::fake(['https://payments.yoco.com/api/checkouts/*' => Http::response([
            'id' => 'ch_abc123', 'status' => 'completed', 'amount' => 9999,
            'currency' => 'ZAR', 'externalId' => 'ORD-REFUND-TEST', 'paymentId' => 'p_abc',
        ], 200)]);
        $this->refundWebhook(8050, 'evt_wrong_checkout_amount')->assertStatus(503);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 0);
    }

    public function test_missing_evidence_table_fails_closed(): void
    {
        $order = $this->order();
        $this->fakeCheckout();
        Schema::drop('refund_reconciliations');
        $this->refundWebhook(8050, 'evt_no_ledger')->assertStatus(503);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_disabled_feature_ignores_refund_event_without_changes(): void
    {
        $order = $this->order();
        config()->set('refunds.enabled', false);
        $this->refundWebhook(8050, 'evt_disabled')->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 0);
    }

    private function fakePayfast(int $refundedCents = 8050, bool $matched = true): void
    {
        Http::fake(function ($request) use ($refundedCents, $matched) {
            if ($request->method() !== 'GET') {
                return Http::response(['code' => 405], 405);
            }
            if (str_contains($request->url(), '/process/query/')) {
                return Http::response([
                    'code' => 200, 'status' => 'success',
                    'data' => ['response' => [
                        'pf_payment_id' => 123456789,
                        'm_payment_id' => $matched ? 'ORD-REFUND-TEST' : 'OTHER-ORDER',
                        'status' => 'COMPLETE', 'amount' => 8050,
                    ]],
                ], 200);
            }
            if (str_contains($request->url(), '/refunds/')) {
                return Http::response([
                    'code' => 200, 'status' => 'success',
                    'data' => ['response' => ['transactions' => [
                        ['type' => 'Funds Received', 'amount' => 8050, 'date' => '2026-12-25 10:00:00'],
                        ['type' => 'Funds Received (Refund)', 'amount' => '-'.$refundedCents, 'date' => '2026-12-26 10:00:00'],
                    ]]],
                ], 200);
            }
            return Http::response(['code' => 404], 404);
        });
    }

    public function test_payfast_dry_run_does_not_update_and_apply_uses_read_only_history(): void
    {
        $order = $this->order('payfast');
        $this->fakePayfast();
        $this->assertSame(0, Artisan::call('refunds:reconcile-payfast', ['order' => $order->order_number]));
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 0);

        $this->assertSame(0, Artisan::call('refunds:reconcile-payfast', [
            'order' => $order->order_number, '--apply' => true,
        ]));
        $this->assertSame(0, Artisan::call('refunds:reconcile-payfast', [
            'order' => $order->order_number, '--apply' => true,
        ]));
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 1);
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && str_contains($request->url(), '/refunds/'));
    }

    public function test_payfast_wrong_order_reference_fails_closed(): void
    {
        $order = $this->order('payfast');
        $this->fakePayfast(8050, false);
        $this->assertSame(1, Artisan::call('refunds:reconcile-payfast', [
            'order' => $order->order_number, '--apply' => true,
        ]));
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('refund_reconciliations', 0);
    }

    public function test_payfast_partial_refund_is_recorded_but_order_remains_paid(): void
    {
        $order = $this->order('payfast');
        $this->fakePayfast(1000);
        $this->assertSame(0, Artisan::call('refunds:reconcile-payfast', [
            'order' => $order->order_number, '--apply' => true,
        ]));
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseHas('refund_reconciliations', ['amount_cents' => 1000, 'source' => 'api_snapshot']);
    }
}
