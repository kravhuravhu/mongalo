<?php

namespace App\Services;

use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Services\PaymentGateways\YocoGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Confirm money movement from Yoco's authenticated API, not a browser redirect. */
final class YocoPaymentConfirmationService
{
    public function confirm(Order $order, YocoGateway $gateway, ?array $checkout = null): bool
    {
        $checkoutId = $order->transaction_id;
        if ($order->payment_method !== 'yoco' || !is_string($checkoutId)
            || !preg_match('/^[A-Za-z0-9_-]{3,128}$/D', $checkoutId)) {
            return false;
        }

        $checkout ??= $gateway->fetchCheckout($checkoutId);
        if (!is_array($checkout) || ($checkout['id'] ?? null) !== $checkoutId
            || !$gateway->belongsToOrder($checkout, $order)
            || ($checkout['status'] ?? null) !== 'completed'
            || !is_string($checkout['paymentId'] ?? null)
            || $checkout['paymentId'] === '') {
            return false;
        }

        $firstConfirmation = DB::transaction(function () use ($order, $checkoutId) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
            if (!$locked || $locked->payment_method !== 'yoco'
                || $locked->transaction_id !== $checkoutId
                || $locked->payment_status !== 'pending') {
                return false;
            }
            $locked->update(['payment_status' => 'paid']);
            return true;
        }, 3);

        if ($firstConfirmation) {
            $confirmed = $order->fresh();
            try {
                Mail::to($confirmed->buyer_email)->send(new OrderConfirmation($confirmed));
            } catch (Throwable $e) {
                Log::warning('Yoco customer confirmation not accepted', [
                    'order_id' => $confirmed->id, 'failure_class' => class_basename($e),
                ]);
            }
            try {
                app(AdminNotificationService::class)->notifyNewOrder($confirmed);
            } catch (Throwable $e) {
                Log::warning('Yoco admin confirmation not accepted', [
                    'order_id' => $confirmed->id, 'failure_class' => class_basename($e),
                ]);
            }
        }

        // Duplicate valid confirmations are safe, even if the webhook arrived first.
        return $firstConfirmation || $order->fresh()?->payment_status === 'paid';
    }
}
