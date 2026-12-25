<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminAccountExperienceTest extends TestCase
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('payment_status')->nullable();
            $table->string('order_type')->nullable();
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
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('status')->nullable();
            $table->timestamps();
        });
        Schema::create('invite_requests', function (Blueprint $table) {
            $table->id();
            $table->string('status')->nullable();
            $table->timestamps();
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['invite_requests', 'contact_messages', 'order_items', 'orders', 'settings', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function signIn(string $role, string $email): Admin
    {
        $admin = new Admin();
        $admin->name = 'Staff member';
        $admin->email = $email;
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

    public function test_super_admin_sees_one_manage_button_per_other_account_and_one_confirmation_dialog(): void
    {
        $this->signIn('super_admin', 'owner@example.test');
        $other = new Admin();
        $other->name = 'Order Manager';
        $other->email = 'orders@example.test';
        $other->password = Hash::make('A-long-test-password!');
        $other->role = 'orders_manager';
        $other->is_active = true;
        $other->save();

        $this->get(route('admin.admins.index'))
            ->assertOk()
            ->assertSee('Manage account')
            ->assertSee('accountManageDialog')
            ->assertSee('data-role-url=', false)
            ->assertSee('Settings')
            ->assertDontSee('security-action-group');
    }

    public function test_restricted_staff_do_not_see_super_admin_tools_in_navigation(): void
    {
        $this->signIn('orders_manager', 'orders@example.test');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Free Collections')
            ->assertSee('Account security')
            ->assertDontSee('href="'.route('admin.admins.index').'"', false)
            ->assertDontSee('href="'.route('admin.notifications.index').'"', false);
    }
}
