<?php

namespace Tests\Feature;

use App\Services\PaymentGateways\YocoGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YocoCheckoutGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('payment.yoco.active', true);
        config()->set('payment.yoco.secret_key', 'sk_test_this-is-only-a-test-key');
        config()->set('payment.yoco.webhook_secret', 'whsec_'.base64_encode('test-signing-key'));
        config()->set('payment.currency', 'ZAR');
    }

    public function test_yoco_is_opt_in_and_needs_credentials(): void
    {
        config()->set('payment.yoco.active', false);
        $this->assertFalse((new YocoGateway())->isAvailable());
        config()->set('payment.yoco.active', true);
        config()->set('payment.yoco.secret_key', '');
        $this->assertFalse((new YocoGateway())->isAvailable());
        config()->set('payment.yoco.secret_key', 'sk_test_this-is-only-a-test-key');
        config()->set('payment.yoco.webhook_secret', '');
        $this->assertFalse((new YocoGateway())->isAvailable());
    }

    public function test_signature_validation_rejects_modified_and_expired_events(): void
    {
        $gateway = new YocoGateway();
        $body = '{"type":"payment.succeeded","payload":{}}';
        $ts = (string) time();
        $sig = base64_encode(hash_hmac('sha256', 'event-one.'.$ts.'.'.$body, 'test-signing-key', true));
        $request = Request::create('/payment/yoco/webhook', 'POST', [], [], [], [
            'HTTP_WEBHOOK_ID' => 'event-one',
            'HTTP_WEBHOOK_TIMESTAMP' => $ts,
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$sig,
        ], $body);
        $this->assertTrue($gateway->verifyWebhookSignature($request));
        $modified = Request::create('/payment/yoco/webhook', 'POST', [], [], [], [
            'HTTP_WEBHOOK_ID' => 'event-one',
            'HTTP_WEBHOOK_TIMESTAMP' => $ts,
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$sig,
        ], $body.' ');
        $this->assertFalse($gateway->verifyWebhookSignature($modified));
        $expired = Request::create('/payment/yoco/webhook', 'POST', [], [], [], [
            'HTTP_WEBHOOK_ID' => 'event-one',
            'HTTP_WEBHOOK_TIMESTAMP' => (string) (time() - 600),
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$sig,
        ], $body);
        $this->assertFalse($gateway->verifyWebhookSignature($expired));
    }

    public function test_create_checkout_uses_cents_and_validates_retrieved_details(): void
    {
        $order = new \App\Models\Order([
            'order_number' => 'ORD-TEST-YOCO', 'amount' => 80.50,
            'payment_method' => 'yoco', 'payment_status' => 'pending',
        ]);
        Http::fake(['https://payments.yoco.com/*' => Http::response([
            'id' => 'ch_test123', 'status' => 'created', 'amount' => 8050,
            'currency' => 'ZAR', 'externalId' => 'ORD-TEST-YOCO',
            'redirectUrl' => 'https://c.yoco.com/checkout/test123',
        ], 200)]);
        $result = (new YocoGateway())->initiate($order);
        $this->assertTrue($result['success']);
        $this->assertSame('ch_test123', $result['transaction_id']);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['amount'] === 8050 && $request['currency'] === 'ZAR'
            && $request['externalId'] === 'ORD-TEST-YOCO');
    }

    public function test_unsafe_redirect_host_cannot_be_used(): void
    {
        $order = new \App\Models\Order([
            'order_number' => 'ORD-TEST-YOCO', 'amount' => 80.50,
            'payment_method' => 'yoco', 'payment_status' => 'pending',
        ]);
        Http::fake(['https://payments.yoco.com/*' => Http::response([
            'id' => 'ch_test123', 'status' => 'created', 'amount' => 8050,
            'currency' => 'ZAR', 'externalId' => 'ORD-TEST-YOCO',
            'redirectUrl' => 'https://c.yoco.com.evil.example/checkout/test123',
        ], 200)]);
        $this->assertFalse((new YocoGateway())->initiate($order)['success']);
    }
}
