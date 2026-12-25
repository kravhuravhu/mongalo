<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\AdminOperationsOverview;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminOperationsOverviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_type')->nullable();
            $table->string('payment_status');
            $table->string('delivery_type')->nullable();
            $table->string('fulfillment_status')->nullable();
            $table->unsignedBigInteger('collection_batch_id')->nullable();
            $table->timestamp('batch_notified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('edition')->default('digital');
            $table->boolean('is_free')->default(false);
        });
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->boolean('is_past')->default(false);
            $table->string('recurrence')->nullable();
            $table->date('recurrence_ends_on')->nullable();
            $table->timestamps();
        });
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('payment_status');
            $table->timestamps();
        });
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('invite_requests', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('baptism_requests', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('notification_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        foreach (['notification_attempts', 'baptism_requests', 'invite_requests', 'contact_messages',
            'event_registrations', 'events', 'order_items', 'orders'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function role(string $role, bool $enabled = true): Admin
    {
        $admin = new Admin();
        $admin->role = $role;
        $admin->is_active = $enabled;
        return $admin;
    }

    public function test_scoped_roles_see_only_authorized_queues(): void
    {
        $overview = app(AdminOperationsOverview::class);
        foreach (['orders_manager', 'content_editor', 'support_staff'] as $role) {
            $cards = $overview->cards($this->role($role));
            $this->assertNotEmpty($cards);
            foreach ($cards as $card) {
                $this->assertTrue($this->role($role)->canAccessAdminRoute($card['route']));
                $this->assertNotSame('admin.notifications.index', $card['route']);
            }
        }
        $this->assertSame([], $overview->cards($this->role('orders_manager', false)));
        $this->assertSame([], $overview->cards($this->role('unknown')));
    }

    public function test_overdue_shipments_count_only_paid_hardcopies_needing_fulfillment(): void
    {
        foreach ([
            ['paid', 'hardcopy', 'awaiting_shipment', 72],
            ['paid', 'digital', 'awaiting_shipment', 72],
            ['failed', 'hardcopy', 'awaiting_shipment', 72],
            ['paid', 'hardcopy', 'shipped', 72],
            ['paid', 'hardcopy', 'awaiting_address', 2],
        ] as [$payment, $delivery, $fulfillment, $hours]) {
            DB::table('orders')->insert([
                'payment_status' => $payment, 'delivery_type' => $delivery,
                'fulfillment_status' => $fulfillment,
                'created_at' => now()->subHours($hours), 'updated_at' => now(),
            ]);
        }
        $cards = app(AdminOperationsOverview::class)->cards($this->role('orders_manager'));
        $shipping = collect($cards)->firstWhere('label', 'Shipments waiting 48h+');
        $this->assertSame(1, $shipping['count']);
    }

    public function test_collection_count_includes_paid_mixed_with_free_hardcopy_only(): void
    {
        $paid = DB::table('orders')->insertGetId([
            'order_type' => 'mixed', 'payment_status' => 'paid', 'delivery_type' => 'hardcopy',
            'fulfillment_status' => 'awaiting_collection', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $pending = DB::table('orders')->insertGetId([
            'order_type' => 'mixed', 'payment_status' => 'pending', 'delivery_type' => 'hardcopy',
            'fulfillment_status' => 'awaiting_collection', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([$paid, $pending] as $id) {
            DB::table('order_items')->insert(['order_id' => $id, 'edition' => 'hardcopy', 'is_free' => true]);
        }
        $cards = app(AdminOperationsOverview::class)->cards($this->role('orders_manager'));
        $this->assertSame(1, collect($cards)->firstWhere('label', 'Free collections to schedule')['count']);
    }

    public function test_only_full_administrators_have_notification_monitor_access(): void
    {
        $overview = app(AdminOperationsOverview::class);
        $this->assertTrue($overview->isFullAdmin($this->role('super_admin')));
        $this->assertTrue($overview->isFullAdmin($this->role('admin')));
        $this->assertFalse($overview->isFullAdmin($this->role('content_editor')));
        $this->assertFalse($this->role('orders_manager')->canAccessAdminRoute('admin.notifications.index'));
        $this->assertFalse($this->role('support_staff')->canAccessAdminRoute('admin.notifications.index'));
        $this->assertTrue($this->role('admin')->canAccessAdminRoute('admin.notifications.index'));
    }
}
