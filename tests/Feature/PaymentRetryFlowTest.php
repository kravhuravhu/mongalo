<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Setting;
use App\Services\PaymentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class PaymentRetryFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->timestamps();
        });
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('book_id')->nullable();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('payment_status');
            $table->string('payment_method');
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('book_id')->nullable();
            $table->string('title');
            $table->string('edition')->default('digital');
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['order_items', 'orders', 'books', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function order(string $number = 'ORD-RETRY-001', string $status = 'pending'): void
    {
        DB::table('orders')->insert([
            'order_number' => $number,
            'buyer_name' => 'Private Buyer',
            'buyer_email' => 'private-buyer@example.test',
            'payment_status' => $status,
            'payment_method' => 'payfast',
            'amount' => 80.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_cancellation_keeps_gateway_status_pending_and_binds_retry_to_session(): void
    {
        $this->order();
        $this->withSession(['payment_order_number' => 'ORD-RETRY-001'])
            ->get(route('payment.cancel', ['gateway' => 'payfast']))
            ->assertRedirect(route('payment.failure', ['order' => 'ORD-RETRY-001']))
            ->assertSessionHas('payment_recovery_order_number', 'ORD-RETRY-001');

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-RETRY-001', 'payment_status' => 'pending',
        ]);
    }

    public function test_forged_gateway_order_number_cannot_capture_another_order(): void
    {
        $this->order();
        $this->withSession(['payment_order_number' => 'ORD-RETRY-001'])
            ->get(route('payment.cancel', ['gateway' => 'payfast', 'm_payment_id' => 'ORD-FORGED']))
            ->assertRedirect(route('payment.failure'))
            ->assertSessionMissing('payment_recovery_order_number');
    }

    public function test_retry_requires_the_original_browser_session(): void
    {
        $this->order();
        $this->post(route('payment.retry', ['order' => 'ORD-RETRY-001']))
            ->assertForbidden();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_retry_reuses_existing_order_without_creating_a_second_order(): void
    {
        $this->order();
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('isAvailable')->once()->andReturn(true);
        $gateway->shouldReceive('initiate')->once()->andReturn([
            'success' => true,
            'is_sandbox' => true,
            'form_data' => ['merchant_id' => 'test'],
        ]);
        $service = Mockery::mock(PaymentService::class);
        $service->shouldReceive('getGateway')->once()->with('payfast')->andReturn($gateway);
        $this->app->instance(PaymentService::class, $service);

        $this->withSession(['payment_recovery_order_number' => 'ORD-RETRY-001'])
            ->post(route('payment.retry', ['order' => 'ORD-RETRY-001']))
            ->assertOk()->assertViewIs('public.payment.v160.checkout');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-RETRY-001', 'payment_status' => 'pending',
        ]);
    }

    public function test_paid_order_does_not_start_another_payment_attempt(): void
    {
        $this->order('ORD-RETRY-001', 'paid');
        $this->withSession(['payment_recovery_order_number' => 'ORD-RETRY-001'])
            ->post(route('payment.retry', ['order' => 'ORD-RETRY-001']))
            ->assertRedirect(route('payment.success', ['order' => 'ORD-RETRY-001']))
            ->assertSessionMissing('payment_recovery_order_number');
    }
}
