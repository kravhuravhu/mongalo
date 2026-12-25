<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\OrderItem;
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

    public function test_mixed_order_needs_confirmed_payment_and_free_hardcopy(): void
    {
        $mixed = new Order([
            'order_type' => 'mixed',
            'delivery_type' => 'hardcopy',
            'payment_status' => 'paid',
            'fulfillment_status' => 'awaiting_collection',
        ]);
        $mixed->setRelation('items', collect([
            new OrderItem(['edition' => 'digital', 'is_free' => false]),
            new OrderItem(['edition' => 'hardcopy', 'is_free' => true]),
        ]));
        $this->assertTrue($mixed->isEligibleForCollectionBatch());

        foreach (['pending', 'refunded', 'failed'] as $status) {
            $mixed->payment_status = $status;
            $this->assertFalse($mixed->isEligibleForCollectionBatch());
        }
        $mixed->payment_status = 'paid';
        $mixed->setRelation('items', collect([new OrderItem(['edition' => 'hardcopy', 'is_free' => false])]));
        $this->assertFalse($mixed->isEligibleForCollectionBatch());
        $mixed->setRelation('items', collect([new OrderItem(['edition' => 'hardcopy', 'is_free' => true])]));
        $mixed->fulfillment_status = 'awaiting_shipment';
        $this->assertFalse($mixed->isEligibleForCollectionBatch());
        $mixed->fulfillment_status = 'awaiting_collection';
        $mixed->collection_batch_id = 12;
        $this->assertFalse($mixed->isEligibleForCollectionBatch());
    }
}
