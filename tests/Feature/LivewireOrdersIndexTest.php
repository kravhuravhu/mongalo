<?php

namespace Tests\Feature;

use App\Livewire\Admin\OrdersIndex;
use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireOrdersIndexTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('role');
            $table->boolean('is_active')->default(true);
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key');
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
            $table->string('order_type')->nullable();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('payment_status');
            $table->string('delivery_type')->nullable();
            $table->string('fulfillment_status')->nullable();
            $table->string('collection_location')->nullable();
            $table->unsignedBigInteger('collection_batch_id')->nullable();
            $table->timestamp('batch_notified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('title');
            $table->string('edition')->default('digital');
            $table->boolean('is_free')->default(false);
            $table->timestamps();
        });
        Schema::create('collection_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code')->nullable();
            $table->timestamps();
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['collection_batches', 'order_items', 'orders', 'books', 'settings', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function signIn(string $role = 'orders_manager'): Admin
    {
        $admin = new Admin();
        $admin->name = 'Test Admin';
        $admin->email = 'test@example.com';
        $admin->password = Hash::make('A-long-test-password!');
        $admin->role = $role;
        $admin->is_active = true;
        $admin->two_factor_confirmed_at = now();
        $admin->save();
        session()->put([
            'admin_id' => $admin->id,
            'admin_mfa_verified' => true,
            'admin_password_fingerprint' => hash('sha256', $admin->password),
        ]);
        return $admin;
    }

    private function order(string $number, string $status = 'paid', array $attributes = []): int
    {
        return DB::table('orders')->insertGetId(array_merge([
            'order_number' => $number,
            'buyer_name' => 'Member',
            'buyer_email' => 'member@example.com',
            'amount' => 120,
            'payment_status' => $status,
            'delivery_type' => 'digital',
            'fulfillment_status' => 'complete',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    public function test_orders_manager_can_search_and_filter_without_disclosing_other_results(): void
    {
        $this->signIn();
        $this->order('ORD-PAID-001', 'paid', ['buyer_name' => 'Needle Customer']);
        $this->order('ORD-PENDING-002', 'pending', ['buyer_name' => 'Other Customer']);

        Livewire::test(OrdersIndex::class)
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 2)
            ->set('search', 'Needle')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1
                && $orders->first()->order_number === 'ORD-PAID-001')
            ->set('search', '')
            ->call('setFilter', 'pending')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1
                && $orders->first()->order_number === 'ORD-PENDING-002')
            ->call('clearFilters')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 2);
    }

    public function test_hardcopy_free_request_and_related_item_search(): void
    {
        $this->signIn();
        $target = $this->order('ORD-HARDCOPY', 'free', [
            'delivery_type' => 'hardcopy', 'order_type' => 'free_request',
            'fulfillment_status' => 'awaiting_collection',
        ]);
        DB::table('order_items')->insert([
            'order_id' => $target, 'title' => 'Specific Book Title',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->order('ORD-DIGITAL', 'paid');

        Livewire::test(OrdersIndex::class)
            ->call('setFilter', 'hardcopy')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1)
            ->call('setFilter', 'free_request')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1)
            ->call('setFilter', 'awaiting_collection')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1)
            ->call('clearFilters')
            ->set('search', 'Specific Book')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1
                && $orders->first()->order_number === 'ORD-HARDCOPY');
    }

    public function test_pagination_is_bounded_to_twenty_orders(): void
    {
        $this->signIn();
        for ($i = 1; $i <= 23; $i++) {
            $this->order(sprintf('ORD-TEST-%03d', $i));
        }

        Livewire::test(OrdersIndex::class)
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 23 && $orders->count() === 20)
            ->call('nextPage')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 23 && $orders->count() === 3)
            ->call('setFilter', 'failed')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 0 && $orders->currentPage() === 1);
    }

    public function test_support_staff_and_anonymous_users_are_forbidden(): void
    {
        Livewire::test(OrdersIndex::class)->assertForbidden();
        $this->signIn('support_staff');
        Livewire::test(OrdersIndex::class)->assertForbidden();
    }

    public function test_mfa_or_role_revocation_blocks_updates(): void
    {
        $admin = $this->signIn();
        $livewire = Livewire::test(OrdersIndex::class)->assertOk();
        $admin->role = 'support_staff';
        $admin->save();
        $livewire->call('setFilter', 'paid')->assertForbidden();

        $admin->role = 'orders_manager';
        $admin->save();
        $livewire = Livewire::test(OrdersIndex::class)->assertOk();
        session()->forget('admin_mfa_verified');
        $livewire->call('setFilter', 'paid')->assertForbidden();
    }
}
