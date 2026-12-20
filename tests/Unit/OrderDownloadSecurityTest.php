<?php

namespace Tests\Unit;

use App\Models\Order;
use Carbon\Carbon;
use Tests\TestCase;

class OrderDownloadSecurityTest extends TestCase
{
    public function test_paid_order_requires_a_future_expiry(): void
    {
        $order = new Order();
        $order->payment_status = 'paid';
        $order->expires_at = null;
        $this->assertFalse($order->isDownloadable());

        $order->expires_at = Carbon::now()->subMinute();
        $this->assertFalse($order->isDownloadable());

        $order->expires_at = Carbon::now()->addHour();
        $this->assertTrue($order->isDownloadable());
    }

    public function test_free_order_with_future_expiry_is_downloadable(): void
    {
        $order = new Order();
        $order->payment_status = 'free';
        $order->expires_at = Carbon::now()->addHour();
        $this->assertTrue($order->isDownloadable());
    }

    public function test_unpaid_or_failed_orders_are_not_downloadable(): void
    {
        foreach (['pending', 'failed', 'refunded'] as $status) {
            $order = new Order();
            $order->payment_status = $status;
            $order->expires_at = Carbon::now()->addHour();
            $this->assertFalse($order->isDownloadable(), "Status {$status} must not be downloadable.");
        }
    }
}
