<?php

namespace Tests\Feature;

use App\Livewire\Admin\NotificationFeed;
use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireNotificationFeedTest extends TestCase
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
        \App\Models\Setting::flushCache();
        Schema::create('notification_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('status');
            $table->string('failure_class')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        \App\Models\Setting::flushCache();
        Schema::dropIfExists('settings');
        Schema::dropIfExists('notification_attempts');
        Schema::dropIfExists('admins');
        parent::tearDown();
    }

    private function signIn(string $role): Admin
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

    public function test_live_notification_filter_and_counts(): void
    {
        $this->signIn('admin');
        foreach (['accepted', 'failed'] as $status) {
            DB::table('notification_attempts')->insert([
                'category' => 'event_registration',
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Livewire::test(NotificationFeed::class)
            ->assertSee('Transport accepted (7 days)')
            ->assertSee('Send failures')
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 2)
            ->set('status', 'failed')
            ->assertSee('Send failed')
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 1
                && $attempts->first()->status === 'failed');
    }

    public function test_restricted_staff_cannot_read_notification_feed(): void
    {
        $this->signIn('support_staff');
        Livewire::test(NotificationFeed::class)->assertForbidden();
    }
}
