<?php

namespace App\Services;

use App\Mail\DigitalAccessReminder;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/** Single policy shared by direct Buy Now and the multi-book cart. */
final class RepeatPurchasePolicy
{
    public function maxUnits(): int
    {
        return max(1, (int) config('purchases.max_units_per_order', 30));
    }

    public function completedPurchases(string $email): int
    {
        return Order::query()
            ->whereRaw('LOWER(TRIM(buyer_email)) = ?', [$this->normalizeEmail($email)])
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', now()->subMonthsNoOverflow(
                max(1, (int) config('purchases.rolling_months', 5))
            ))
            ->count();
    }

    public function hasReachedPaidOrderLimit(string $email): bool
    {
        return $this->completedPurchases($email)
            >= max(1, (int) config('purchases.max_completed_orders', 15));
    }

    /**
     * Return entitlement details only inside the server. Never expose the token
     * or previous order number to the browser during checkout.
     *
     * @return array{order: Order, token: string}|null
     */
    public function activeDigitalAccess(string $email, Book $book): ?array
    {
        $email = $this->normalizeEmail($email);
        $item = OrderItem::query()->with('order')
            ->where('book_id', $book->id)
            ->where('edition', 'digital')
            ->whereNotNull('download_token')
            ->where('download_token', '!=', '')
            ->whereHas('order', fn ($query) => $query
                ->whereRaw('LOWER(TRIM(buyer_email)) = ?', [$email])
                ->where('payment_status', 'paid')
                ->whereNotNull('expires_at')
                ->where('expires_at', '>', now()))
            ->orderByDesc('id')->first();
        if ($item && $item->order) {
            return ['order' => $item->order, 'token' => $item->download_token];
        }

        // Legacy single-book orders can use their original order token even if
        // a later backfill created order_items rows without digital tokens.
        $legacy = Order::query()
            ->where('book_id', $book->id)
            ->where('delivery_type', 'digital')
            ->where('payment_status', 'paid')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->whereNotNull('download_token')
            ->where('download_token', '!=', '')
            ->whereRaw('LOWER(TRIM(buyer_email)) = ?', [$email])
            ->orderByDesc('id')->first();

        return $legacy ? ['order' => $legacy, 'token' => $legacy->download_token] : null;
    }

    /** Returns false if the hourly resend limit is reached. Mail errors bubble up. */
    public function resendDigitalAccess(array $access, Book $book): bool
    {
        $order = $access['order'];
        $key = 'digital-access-resend:'.hash('sha256', $this->normalizeEmail($order->buyer_email).'|'.$book->id);
        $limit = max(1, (int) config('purchases.digital_resend_per_hour', 3));
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return false;
        }
        RateLimiter::hit($key, 3600);
        Mail::to($order->buyer_email)->send(new DigitalAccessReminder(
            $book->title,
            route('payment.download', $access['token']),
            $order->expires_at
        ));
        return true;
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}
