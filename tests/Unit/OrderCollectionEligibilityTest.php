<?php

namespace Tests\Unit;

use App\Models\Order;
use Tests\TestCase;

class OrderCollectionEligibilityTest extends TestCase
{
    private function requestOrder(): Order
    {
        return new Order([
            'order_type' => 'free_request',
            'delivery_type' => 'hardcopy',
            'payment_status' => 'free',
            'fulfillment_status' => 'awaiting_collection',
        ]);
    }

    public function test_only_pending_free_hardcopy_requests_are_eligible(): void
    {
        $this->assertTrue($this->requestOrder()->isEligibleForCollectionBatch());

        foreach (['failed', 'refunded', 'pending'] as $status) {
            $order = $this->requestOrder();
            $order->payment_status = $status;
            $this->assertFalse($order->isEligibleForCollectionBatch());
        }
        foreach (['ready_for_collection', 'collected', 'delivered'] as $status) {
            $order = $this->requestOrder();
            $order->fulfillment_status = $status;
            $this->assertFalse($order->isEligibleForCollectionBatch());
        }
        $order = $this->requestOrder();
        $order->collection_batch_id = 1;
        $this->assertFalse($order->isEligibleForCollectionBatch());
        $order = $this->requestOrder();
        $order->batch_notified_at = now();
        $this->assertFalse($order->isEligibleForCollectionBatch());
        $order = $this->requestOrder();
        $order->delivery_type = 'digital';
        $this->assertFalse($order->isEligibleForCollectionBatch());
        $order = $this->requestOrder();
        $order->order_type = 'standard';
        $this->assertFalse($order->isEligibleForCollectionBatch());
    }

    public function test_paid_free_resource_request_can_be_collected(): void
    {
        $order = $this->requestOrder();
        $order->payment_status = 'paid';
        $this->assertTrue($order->isEligibleForCollectionBatch());
    }
}
