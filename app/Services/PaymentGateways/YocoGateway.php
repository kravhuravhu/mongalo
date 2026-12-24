<?php

namespace App\Services\PaymentGateways;

use App\Abstracts\BasePaymentGateway;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Yoco-hosted checkout. Card details never reach this application. */
class YocoGateway extends BasePaymentGateway
{
    private const API_URL = 'https://payments.yoco.com/api';

    protected function getDefaultName(): string
    {
        return 'yoco';
    }

    protected function getDefaultConfig(): array
    {
        return [
            'environment' => str_starts_with((string) config('payment.yoco.secret_key', ''), 'sk_test') ? 'test' : 'live',
            'active' => (bool) config('payment.yoco.active', false),
            'secret_key' => (string) config('payment.yoco.secret_key', ''),
            'webhook_secret' => (string) config('payment.yoco.webhook_secret', ''),
        ];
    }

    protected function getMerchantCredentials(): array
    {
        return ['secret_key' => $this->config['secret_key']];
    }

    public function isAvailable(): bool
    {
        return $this->isActive
            && strlen((string) $this->config['secret_key']) >= 12
            && str_starts_with((string) $this->config['webhook_secret'], 'whsec_')
            && strlen((string) $this->config['webhook_secret']) >= 15
            && strtoupper((string) config('payment.currency', 'ZAR')) === 'ZAR';
    }

    public function initiate(Order $order, array $data = []): array
    {
        if (!$this->isAvailable() || $order->payment_method !== 'yoco'
            || $order->payment_status !== 'pending') {
            return $this->unavailable();
        }

        // A refresh/retry resumes the same checkout instead of charging twice.
        if ($order->transaction_id) {
            $existing = $this->fetchCheckout((string) $order->transaction_id);
            if (!$existing || !$this->belongsToOrder($existing, $order)) {
                return $this->unavailable();
            }
            return $this->checkoutResult($existing, $order);
        }

        $payload = [
            'amount' => (int) round(((float) $order->amount) * 100),
            'currency' => 'ZAR',
            'externalId' => $order->order_number,
            'metadata' => ['orderNumber' => $order->order_number],
            'successUrl' => $this->getReturnUrl(),
            'failureUrl' => $this->getCancelUrl(),
            'cancelUrl' => $this->getCancelUrl(),
        ];
        if ($payload['amount'] < 1) {
            return $this->unavailable();
        }

        try {
            $response = Http::withToken($this->config['secret_key'])->acceptJson()->timeout(12)
                ->withHeaders(['Idempotency-Key' => hash('sha256', 'mongalo-yoco-'.$order->order_number)])
                ->post(self::API_URL.'/checkouts', $payload);
            if (!$response->successful()) {
                Log::warning('Yoco checkout creation rejected', ['http_status' => $response->status()]);
                return $this->unavailable();
            }
            $checkout = $response->json();
            if (!is_array($checkout) || !$this->belongsToOrder($checkout, $order)) {
                Log::warning('Yoco checkout response failed order validation');
                return $this->unavailable();
            }
            return $this->checkoutResult($checkout, $order);
        } catch (Throwable $e) {
            Log::warning('Yoco checkout service unavailable', ['error_class' => class_basename($e)]);
            return $this->unavailable();
        }
    }

    private function checkoutResult(array $checkout, Order $order): array
    {
        $status = (string) ($checkout['status'] ?? '');
        $url = $checkout['redirectUrl'] ?? null;
        if ($status !== 'completed' && (!in_array($status, ['created', 'started', 'processing'], true)
            || !$this->isSafeCheckoutUrl($url))) {
            return $this->unavailable();
        }
        return [
            'success' => true,
            'status' => $status,
            'gateway' => 'yoco',
            'order_number' => $order->order_number,
            'transaction_id' => (string) $checkout['id'],
            'redirect_url' => $status === 'completed'
                ? route('payment.success', ['order' => $order->order_number]) : $url,
        ];
    }

    private function isSafeCheckoutUrl(mixed $url): bool
    {
        if (!is_string($url) || strlen($url) > 2048) {
            return false;
        }
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        return ($parts['scheme'] ?? null) === 'https'
            && ($host === 'yoco.com' || str_ends_with($host, '.yoco.com'))
            && !isset($parts['user']) && !isset($parts['pass']);
    }

    public function fetchCheckout(string $checkoutId): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{3,128}$/D', $checkoutId)
            || strlen((string) $this->config['secret_key']) < 12) {
            return null;
        }
        try {
            $response = Http::withToken($this->config['secret_key'])->acceptJson()->timeout(12)
                ->get(self::API_URL.'/checkouts/'.rawurlencode($checkoutId));
            return $response->successful() && is_array($response->json())
                ? $response->json() : null;
        } catch (Throwable $e) {
            Log::warning('Yoco checkout lookup unavailable', ['error_class' => class_basename($e)]);
            return null;
        }
    }

    public function belongsToOrder(array $checkout, Order $order): bool
    {
        return is_string($checkout['id'] ?? null)
            && (string) ($checkout['externalId'] ?? '') === $order->order_number
            && ($checkout['currency'] ?? null) === 'ZAR'
            && is_int($checkout['amount'] ?? null)
            && $checkout['amount'] === (int) round(((float) $order->amount) * 100);
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $secret = (string) $this->config['webhook_secret'];
        $id = (string) $request->header('webhook-id', '');
        $timestamp = (string) $request->header('webhook-timestamp', '');
        $signatures = (string) $request->header('webhook-signature', '');
        if (!str_starts_with($secret, 'whsec_') || !$id || !ctype_digit($timestamp)
            || abs(time() - (int) $timestamp) > 180 || !$signatures) {
            return false;
        }
        $key = base64_decode(substr($secret, 6), true);
        if ($key === false || $key === '') {
            return false;
        }
        $expected = base64_encode(hash_hmac('sha256',
            $id.'.'.$timestamp.'.'.$request->getContent(), $key, true));
        foreach (explode(' ', $signatures) as $signature) {
            if (str_starts_with($signature, 'v1,')
                && hash_equals($expected, substr($signature, 3))) {
                return true;
            }
        }
        return false;
    }

    // Never trust arbitrary payment callback fields to change order status.
    public function processResponse(array $data): array
    {
        return ['success' => false, 'status' => 'PENDING'];
    }

    public function verify(string $transactionId): array
    {
        $checkout = $this->fetchCheckout($transactionId);
        return [
            'success' => is_array($checkout) && ($checkout['status'] ?? null) === 'completed'
                && !empty($checkout['paymentId']),
            'status' => $checkout['status'] ?? 'unknown',
            'checkout' => $checkout,
        ];
    }

    private function unavailable(): array
    {
        return ['success' => false, 'message' => 'Secure checkout is temporarily unavailable. Please try again later.'];
    }
}
