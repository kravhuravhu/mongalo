<?php

namespace Tests\Feature;

use App\Livewire\Admin\CollectionsIndex;
use App\Livewire\Admin\RegistrationsIndex;
use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireCollectionsRegistrationsTest extends TestCase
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
            $table->string('order_type')->nullable();
            $table->unsignedBigInteger('book_id')->nullable();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone')->nullable();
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
            $table->string('edition')->default('hardcopy');
            $table->boolean('is_free')->default(false);
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });
        Schema::create('collection_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code')->nullable();
            $table->string('location')->nullable();
            $table->date('collection_date')->nullable();
            $table->string('collection_time')->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->nullable();
            $table->date('date');
            $table->time('time')->nullable();
            $table->string('location')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_free')->default(true);
            $table->boolean('is_past')->default(false);
            $table->string('recurrence')->nullable();
            $table->unsignedInteger('recurrence_interval')->default(1);
            $table->date('recurrence_ends_on')->nullable();
            $table->timestamps();
        });
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->date('occurrence_date')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('registration_id')->unique();
            $table->string('payment_status');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['event_registrations', 'events', 'collection_batches', 'order_items', 'orders',
            'books', 'settings', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function signIn(string $role): Admin
    {
        $admin = new Admin();
        $admin->name = 'Staff member';
        $admin->email = 'staff@example.com';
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

    private function order(string $number, string $payment = 'free', array $overrides = []): int
    {
        return DB::table('orders')->insertGetId(array_merge([
            'order_number' => $number,
            'buyer_name' => 'Member',
            'buyer_email' => 'member@example.com',
            'order_type' => 'free_request',
            'payment_status' => $payment,
            'delivery_type' => 'hardcopy',
            'fulfillment_status' => 'awaiting_collection',
            'collection_location' => 'Community Hall',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    private function event(): int
    {
        return DB::table('events')->insertGetId([
            'title' => 'Training Program', 'slug' => 'training-program',
            'date' => now()->addDays(3)->format('Y-m-d'),
            'capacity' => 2, 'recurrence' => 'daily', 'recurrence_interval' => 1,
            'is_free' => 1, 'is_past' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function registration(int $eventId, string $name, string $status, string $date, ?string $expiry = null): void
    {
        DB::table('event_registrations')->insert([
            'event_id' => $eventId, 'name' => $name, 'email' => strtolower($name) . '@example.com',
            'registration_id' => 'REF-' . strtoupper($name), 'payment_status' => $status,
            'occurrence_date' => $date, 'expires_at' => $expiry,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_collection_selection_includes_only_eligible_requests(): void
    {
        $this->signIn('orders_manager');
        $good = $this->order('ORD-ELIGIBLE');
        $this->order('ORD-REFUNDED', 'refunded');
        Livewire::test(CollectionsIndex::class)
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 2)
            ->call('selectVisible')
            ->assertSet('selectedIds', [(string) $good])
            ->set('search', 'REFUNDED')
            ->assertSet('selectedIds', [])
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1)
            ->call('clearFilters')
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 2);
    }

    public function test_paid_mixed_collection_is_selectable_but_unpaid_is_not(): void
    {
        $this->signIn('orders_manager');
        $eligible = $this->order('ORD-MIXED-PAID', 'paid', ['order_type' => 'mixed']);
        $unpaid = $this->order('ORD-MIXED-UNPAID', 'pending', ['order_type' => 'mixed']);
        $notFree = $this->order('ORD-MIXED-NOFREE', 'paid', ['order_type' => 'mixed']);
        foreach ([$eligible, $unpaid] as $id) {
            DB::table('order_items')->insert([
                'order_id' => $id, 'title' => 'Free Bible', 'edition' => 'hardcopy',
                'is_free' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('order_items')->insert([
            'order_id' => $notFree, 'title' => 'Paid Book', 'edition' => 'hardcopy',
            'is_free' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Livewire::test(CollectionsIndex::class)
            ->assertViewHas('pendingCount', fn ($count) => $count === 1)
            ->call('selectVisible')
            ->assertSet('selectedIds', [(string) $eligible]);
    }

    public function test_collection_state_filter_and_pagination(): void
    {
        $this->signIn('orders_manager');
        $this->order('ORD-PENDING');
        $this->order('ORD-SENT', 'free', [
            'fulfillment_status' => 'ready_for_collection', 'batch_notified_at' => now(),
        ]);
        Livewire::test(CollectionsIndex::class)
            ->call('setState', 'pending')
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1)
            ->call('setState', 'sent')
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1)
            ->call('setState', 'bad-state')
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 2);
    }

    public function test_registration_counts_use_each_occurrence_and_exclude_released_seats(): void
    {
        $this->signIn('content_editor');
        $eventId = $this->event();
        $first = now()->addDays(3)->format('Y-m-d');
        $next = now()->addDays(4)->format('Y-m-d');
        $this->registration($eventId, 'Alice', 'free', $first);
        $this->registration($eventId, 'Bob', 'cancelled', $first);
        $this->registration($eventId, 'Carl', 'free', $first, now()->subDay()->toDateTimeString());
        $this->registration($eventId, 'Dina', 'pending', $next);

        Livewire::test(RegistrationsIndex::class, ['eventId' => $eventId])
            ->assertViewHas('dates', function (array $dates) use ($first, $next) {
                $byDay = collect($dates)->keyBy('date');
                return $byDay->get($first)['booked'] === 1
                    && $byDay->get($first)['available'] === 1
                    && $byDay->get($next)['booked'] === 1;
            })
            ->set('search', 'Alice')
            ->assertViewHas('registrations', fn ($rows) => $rows->total() === 1)
            ->set('search', '')
            ->call('setStatus', 'cancelled')
            ->assertViewHas('registrations', fn ($rows) => $rows->total() === 1)
            ->call('setStatus', 'all')
            ->call('setOccurrence', $next)
            ->assertViewHas('registrations', fn ($rows) => $rows->total() === 1);
    }

    public function test_live_updates_require_correct_role_and_current_mfa(): void
    {
        Livewire::test(CollectionsIndex::class)->assertForbidden();
        $admin = $this->signIn('support_staff');
        Livewire::test(CollectionsIndex::class)->assertForbidden();
        Livewire::test(RegistrationsIndex::class, ['eventId' => $this->event()])->assertForbidden();
        $admin->role = 'content_editor';
        $admin->save();
        $livewire = Livewire::test(RegistrationsIndex::class, ['eventId' => DB::table('events')->value('id')])
            ->assertOk();
        session()->forget('admin_mfa_verified');
        $livewire->call('setStatus', 'pending')->assertForbidden();
    }

    public function test_admin_cannot_reactivate_failed_or_expired_registration(): void
    {
        $this->signIn('content_editor');
        $eventId = $this->event();
        $date = now()->addDays(3)->format('Y-m-d');
        $this->registration($eventId, 'Failed', 'failed', $date);
        $this->registration($eventId, 'Expired', 'pending', $date, now()->subMinute()->toDateTimeString());
        foreach (['REF-FAILED', 'REF-EXPIRED'] as $reference) {
            $id = DB::table('event_registrations')->where('registration_id', $reference)->value('id');
            $this->put(route('admin.events.registrations.update', ['registration' => $id]), [
                'status' => 'free',
            ])->assertRedirect()->assertSessionHas('error');
            $this->assertSame($reference === 'REF-FAILED' ? 'failed' : 'pending',
                DB::table('event_registrations')->where('id', $id)->value('payment_status'));
        }
    }

    public function test_collection_selection_drops_ineligible_ids_on_update_and_refresh(): void
    {
        $this->signIn('orders_manager');
        $good = $this->order('ORD-VALID');
        $bad = $this->order('ORD-BAD', 'refunded');

        $component = Livewire::test(CollectionsIndex::class)
            ->set('selectedIds', [(string) $good, (string) $bad, '99999'])
            ->assertSet('selectedIds', [(string) $good]);

        DB::table('orders')->where('id', $good)->update(['payment_status' => 'failed']);
        $component->call('selectVisible')->assertSet('selectedIds', []);
    }
}
