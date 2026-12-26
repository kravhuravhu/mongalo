<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentGateways\YocoGateway;
use App\Services\PaymentService;
use App\Services\RefundReconciliationService;
use App\Services\YocoPaymentConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Yoco Checkout API webhook. This is intentionally separate from PayFast ITN. */
class YocoWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments)
    {
        $gateway = $payments->getGateway('yoco');
        if (!$gateway instanceof YocoGateway || !$gateway->verifyWebhookSignature($request)) {
            return response('Invalid signature', 401);
        }

        $event = json_decode($request->getContent(), true);
        if (!is_array($event)) {
            return response('Invalid event', 400);
        }
        if (in_array(($event['type'] ?? ''), ['refund.succeeded', 'refund.failed'], true)) {
            // Signature was verified above. Failed events never mark a refund.
            if (!config('refunds.enabled', false) || $event['type'] === 'refund.failed') {
                return response('OK', 200);
            }
            try {
                if (app(RefundReconciliationService::class)->recordYocoEvent($event, $gateway)) {
                    return response('OK', 200);
                }
                return response('Refund not verified', 503);
            } catch (Throwable $e) {
                Log::warning('Yoco refund verification rejected', [
                    'failure_class' => class_basename($e),
                ]);
                return response('Refund verification unavailable', 503);
            }
        }
        if (($event['type'] ?? '') !== 'payment.succeeded') {
            // Other notifications cannot change payment state.
            return response('OK', 200);
        }
        $checkoutId = data_get($event, 'payload.metadata.checkoutId');
        if (!is_string($checkoutId) || !preg_match('/^[A-Za-z0-9_-]{3,128}$/D', $checkoutId)) {
            return response('Invalid checkout', 400);
        }
        $order = Order::where('payment_method', 'yoco')->where('transaction_id', $checkoutId)->first();
        if (!$order) {
            // Unknown external checkouts cannot create or modify Mongalo orders.
            return response('OK', 200);
        }
        $checkout = $gateway->fetchCheckout($checkoutId);
        if (!$checkout) {
            return response('Verification unavailable', 503);
        }
        if (!$gateway->belongsToOrder($checkout, $order)
            || ($checkout['id'] ?? '') !== $checkoutId) {
            Log::warning('Yoco checkout did not match local order', ['order_id' => $order->id]);
            return response('Checkout mismatch', 400);
        }
        if (($checkout['status'] ?? '') !== 'completed' || empty($checkout['paymentId'])) {
            return response('Payment unconfirmed', 503);
        }

        if (!app(YocoPaymentConfirmationService::class)->confirm($order, $gateway, $checkout)) {
            return response('Payment unconfirmed', 503);
        }
        return response('OK', 200);
    }
}
