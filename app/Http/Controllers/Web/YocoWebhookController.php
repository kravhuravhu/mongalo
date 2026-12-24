<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Services\AdminNotificationService;
use App\Services\PaymentGateways\YocoGateway;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
        if (($event['type'] ?? '') !== 'payment.succeeded') {
            // No payment state is changed by a cancellation, failure or refund event.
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

        $firstConfirmation = DB::transaction(function () use ($order, $checkoutId) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->payment_status !== 'pending'
                || $locked->payment_method !== 'yoco'
                || $locked->transaction_id !== $checkoutId) {
                return false;
            }
            $locked->update(['payment_status' => 'paid']);
            return true;
        });

        if ($firstConfirmation) {
            $paidOrder = $order->fresh();
            try {
                Mail::to($paidOrder->buyer_email)->send(new OrderConfirmation($paidOrder));
            } catch (Throwable $e) {
                Log::warning('Yoco customer confirmation not accepted', [
                    'order_id' => $paidOrder->id, 'failure_class' => class_basename($e),
                ]);
            }
            app(AdminNotificationService::class)->notifyNewOrder($paidOrder);
        }
        return response('OK', 200);
    }
}
