<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Read-only verification against the merchant's authenticated PayFast API. */
final class PayfastRefundVerifier
{
    public function inspect(Order $order): array
    {
        $id = (string) $order->transaction_id;
        $merchantId = (string) config('refunds.payfast.merchant_id', '');
        $passphrase = (string) config('refunds.payfast.passphrase', '');
        if ($order->payment_method !== 'payfast'
            || !in_array($order->payment_status, ['paid', 'refunded'], true)
            || (float) $order->amount <= 0
            || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $id)
            || !preg_match('/^[0-9]{8}$/D', $merchantId) || $passphrase === '') {
            throw new RuntimeException('PayFast refund lookup is not configured for this order.');
        }

        $payment = data_get($this->get('/process/query/'.rawurlencode($id)), 'data.response');
        $orderCents = (int) round(((float) $order->amount) * 100);
        if (!is_array($payment)
            || (string) ($payment['pf_payment_id'] ?? '') !== $id
            || (string) ($payment['m_payment_id'] ?? '') !== $order->order_number
            || ($payment['status'] ?? null) !== 'COMPLETE'
            || !is_int($payment['amount'] ?? null)
            || $payment['amount'] !== $orderCents) {
            throw new RuntimeException('PayFast original payment identity or amount did not match.');
        }

        $transactions = data_get($this->get('/refunds/'.rawurlencode($id)), 'data.response.transactions');
        if (!is_array($transactions)) {
            throw new RuntimeException('PayFast refund history unavailable or incomplete.');
        }
        $refunded = 0;
        $refundRows = [];
        foreach ($transactions as $transaction) {
            if (!is_array($transaction) || !is_string($transaction['type'] ?? null)) {
                throw new RuntimeException('PayFast refund history contains an invalid entry.');
            }
            $type = $transaction['type'];
            if ($type !== 'Funds Received (Refund)') {
                if (stripos($type, 'refund') !== false) {
                    throw new RuntimeException('Unrecognized PayFast refund transaction type.');
                }
                continue;
            }
            $amount = $transaction['amount'] ?? null;
            $date = $transaction['date'] ?? null;
            if ((!is_string($amount) && !is_int($amount))
                || !preg_match('/^-[0-9]+$/D', (string) $amount)
                || !is_string($date) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$/D', $date)) {
                throw new RuntimeException('PayFast returned ambiguous refund amount or date.');
            }
            $cents = (int) substr((string) $amount, 1);
            if ($cents < 1 || $cents > $orderCents || $refunded > $orderCents - $cents) {
                throw new RuntimeException('PayFast refund amount exceeds original payment.');
            }
            $refunded += $cents;
            $refundRows[] = $date.'|'.$cents;
        }
        sort($refundRows, SORT_STRING);

        return [
            'amount_cents' => $refunded,
            'order_cents' => $orderCents,
            // Immutable fingerprint of the full provider refund-history snapshot.
            'evidence_id' => hash('sha256', $id.'|'.implode(';', $refundRows)),
        ];
    }

    private function get(string $path): array
    {
        $merchantId = (string) config('refunds.payfast.merchant_id');
        $passphrase = (string) config('refunds.payfast.passphrase');
        $headers = [
            'merchant-id' => $merchantId,
            'version' => 'v1',
            'timestamp' => now('Africa/Johannesburg')->format('Y-m-d\TH:i:sP'),
        ];
        $signValues = $headers;
        $signValues['passphrase'] = $passphrase;
        ksort($signValues, SORT_STRING);
        $headers['signature'] = md5(http_build_query($signValues, '', '&', PHP_QUERY_RFC1738));
        $params = config('refunds.payfast.sandbox', true) ? ['testing' => 'true'] : [];
        $response = Http::acceptJson()->timeout(12)->withHeaders($headers)
            ->get('https://api.payfast.co.za'.$path, $params);
        if (!$response->successful() || !is_array($response->json())
            || (int) ($response->json('code') ?? 0) !== 200
            || ($response->json('status') ?? null) !== 'success') {
            throw new RuntimeException('PayFast refund verification API rejected or unavailable.');
        }
        return $response->json();
    }
}
