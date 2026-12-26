<?php

namespace App\Services;

use App\Models\Order;
use App\Services\PaymentGateways\YocoGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Records evidence from a trusted provider, never initiates a refund. */
final class RefundReconciliationService
{
    public function recordYocoEvent(array $event, YocoGateway $gateway): bool
    {
        if (($event['type'] ?? null) !== 'refund.succeeded') {
            return false;
        }
        $eventId = $event['id'] ?? null;
        $payload = $event['payload'] ?? null;
        if (!is_string($eventId) || !preg_match('/^[A-Za-z0-9_-]{3,128}$/D', $eventId)
            || !is_array($payload) || ($payload['status'] ?? null) !== 'succeeded'
            || ($payload['type'] ?? null) !== 'refund'
            || ($payload['currency'] ?? null) !== 'ZAR'
            || !is_int($payload['amount'] ?? null) || $payload['amount'] < 1) {
            return false;
        }

        $secretKey = (string) config('payment.yoco.secret_key', '');
        $expectedMode = str_starts_with($secretKey, 'sk_test') ? 'test' : 'live';
        if (($payload['mode'] ?? null) !== $expectedMode) {
            return false;
        }
        $checkoutId = data_get($payload, 'metadata.checkoutId');
        if (!is_string($checkoutId) || !preg_match('/^[A-Za-z0-9_-]{3,128}$/D', $checkoutId)) {
            return false;
        }

        $order = Order::query()->where('payment_method', 'yoco')
            ->where('transaction_id', $checkoutId)->first();
        if ($order === null) {
            // Valid events for other applications must not modify our database.
            return true;
        }
        if (!in_array($order->payment_status, ['paid', 'refunded'], true)) {
            // Refunds cannot preempt pending payment verification.
            return false;
        }

        // Webhook signatures authenticate the sender. This second check binds
        // the refund to OUR checkout, currency, original amount and payment.
        $checkout = $gateway->fetchCheckout($checkoutId);
        if (!is_array($checkout) || !$gateway->belongsToOrder($checkout, $order)
            || !in_array(($checkout['status'] ?? null), ['completed', 'refunded'], true)
            || !is_string($checkout['paymentId'] ?? null)
            || $checkout['paymentId'] === '') {
            return false;
        }
        $expectedCents = (int) round(((float) $order->amount) * 100);
        if ($expectedCents < 1 || $payload['amount'] > $expectedCents) {
            return false;
        }

        // Partial-refund events carry the *remaining* refundable balance.
        // Require it, then bind it to the cumulative amount under the DB lock.
        // This rejects out-of-order or duplicated partial events with new IDs.
        $remaining = $payload['refundableAmount'] ?? null;
        if ($payload['amount'] < $expectedCents && !is_int($remaining)) {
            return false;
        }
        if ($remaining !== null && (!is_int($remaining)
            || $remaining < 0 || $remaining > $expectedCents)) {
            return false;
        }

        $this->recordVerified($order, 'yoco', $eventId, 'signed_webhook', $payload['amount'], $remaining);
        return true;
    }

    /** Sum refund deltas or take the latest verified cumulative provider snapshot. */
    public function verifiedTotalCents(Order $order): int
    {
        if (!in_array($order->payment_method, ['payfast', 'yoco'], true)
            || !Schema::hasTable('refund_reconciliations')) {
            return 0;
        }
        $query = DB::table('refund_reconciliations')->where('order_id', $order->id)
            ->where('provider', $order->payment_method);
        return $order->payment_method === 'yoco'
            ? (int) $query->sum('amount_cents')
            : (int) $query->max('amount_cents');
    }

    /**
     * Yoco entries are individual succeeded refund deltas.
     * PayFast entries are cumulative read-only API snapshots; use their MAX.
     * Never sum PayFast snapshots or mark partially refunded orders as fully refunded.
     */
    public function recordVerified(Order $order, string $provider, string $eventId,
        string $source, int $amountCents, ?int $expectedRemainingCents = null): string
    {
        if (!config('refunds.enabled', false) || !Schema::hasTable('refund_reconciliations')) {
            throw new RuntimeException('Refund reconciliation is not enabled or its table is missing.');
        }
        if (!in_array($provider, ['payfast', 'yoco'], true)
            || !in_array($source, ['api_snapshot', 'signed_webhook'], true)
            || ($provider === 'payfast') !== ($source === 'api_snapshot')
            || !preg_match('/^[A-Za-z0-9_-]{3,128}$/D', $eventId)
            || $amountCents < 1) {
            throw new RuntimeException('Invalid provider refund evidence.');
        }

        return DB::transaction(function () use ($order, $provider, $eventId, $source, $amountCents, $expectedRemainingCents) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $orderCents = (int) round(((float) $locked->amount) * 100);
            if ($locked->payment_method !== $provider || $orderCents < 1
                || $amountCents > $orderCents
                || !in_array($locked->payment_status, ['paid', 'refunded'], true)) {
                throw new RuntimeException('Order is not eligible for refund reconciliation.');
            }

            $ledger = DB::table('refund_reconciliations');
            $prior = (clone $ledger)->where('provider', $provider)
                ->where('provider_event_id', $eventId)->first();
            if ($prior) {
                if ((int) $prior->order_id !== (int) $locked->id
                    || (int) $prior->amount_cents !== $amountCents
                    || $prior->source !== $source) {
                    throw new RuntimeException('Conflicting refund event replay.');
                }
                // A previously verified partial event may be replayed after a
                // later event has exhausted the refundable balance. It remains
                // valid historical evidence; do not re-check its old balance.
                return $locked->payment_status === 'refunded' ? 'refunded' : 'partial';
            } else {
                (clone $ledger)->insertOrIgnore([
                    'order_id' => $locked->id,
                    'provider' => $provider,
                    'provider_event_id' => $eventId,
                    'source' => $source,
                    'amount_cents' => $amountCents,
                    'verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $entries = DB::table('refund_reconciliations')->where('order_id', $locked->id)
                ->where('provider', $provider);
            $reconciledCents = $source === 'signed_webhook'
                ? (int) $entries->sum('amount_cents')
                : (int) $entries->max('amount_cents');
            if ($reconciledCents > $orderCents) {
                throw new RuntimeException('Provider refund total exceeds order amount.');
            }
            if ($provider === 'yoco' && $expectedRemainingCents !== null
                && $expectedRemainingCents !== $orderCents - $reconciledCents) {
                throw new RuntimeException('Provider remaining refundable balance does not match ledger.');
            }
            if ($reconciledCents === $orderCents && $locked->payment_status === 'paid') {
                $locked->update(['payment_status' => 'refunded']);
            }
            return $locked->fresh()->payment_status === 'refunded' ? 'refunded' : 'partial';
        }, 3);
    }
}
