<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OrderController;
use App\Models\Order;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminRefundSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('order_type')->default('paid');
            $table->string('payment_status');
            $table->string('fulfillment_status')->default('none');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('transaction_id')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('orders');
        parent::tearDown();
    }

    private function order(string $status): Order
    {
        $id = DB::table('orders')->insertGetId([
            'order_number' => 'ORD-REFUND-'.strtoupper($status),
            'order_type' => 'paid',
            'payment_status' => $status,
            'fulfillment_status' => 'none',
            'amount' => 80.50,
            'transaction_id' => 'provider-checkout-test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Order::findOrFail($id);
    }

    private function updateOrder(Order $order, string $nextStatus): \Illuminate\Http\JsonResponse
    {
        $request = Request::create(
            '/admin/orders/'.$order->id,
            'PUT',
            ['payment_status' => $nextStatus],
            [],
            [],
            ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json']
        );

        return app(OrderController::class)->update($request, $order);
    }

    public function test_admin_cannot_forge_refunded_status_even_with_transaction_reference(): void
    {
        $order = $this->order('paid');
        $result = $this->updateOrder($order, 'refunded');
        $this->assertSame(422, $result->getStatusCode());
        $this->assertFalse($result->getData(true)['success']);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_existing_refund_cannot_be_reversed_in_generic_admin_form(): void
    {
        $order = $this->order('refunded');
        $result = $this->updateOrder($order, 'paid');
        $this->assertSame(422, $result->getStatusCode());
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_unrelated_pending_to_failed_status_update_still_works(): void
    {
        $order = $this->order('pending');
        $result = $this->updateOrder($order, 'failed');
        $this->assertSame(200, $result->getStatusCode());
        $this->assertSame('failed', $order->fresh()->payment_status);
    }

    public function test_refund_is_not_an_admin_dropdown_option(): void
    {
        $template = file_get_contents(resource_path('views/admin/orders/show.blade.php'));
        $this->assertNotFalse($template);
        $this->assertStringNotContainsString('<option value="refunded"', $template);
        $this->assertStringContainsString('This form does not issue or confirm a refund.', $template);
        $this->assertStringContainsString('Refunded (existing record)', $template);
    }
}
