<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\AdminRealtimeSession;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminRealtimeSessionTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('admins');
        parent::tearDown();
    }

    private function admin(string $role = 'admin'): Admin
    {
        $admin = new Admin();
        $admin->name = 'Test Admin';
        $admin->email = 'test@example.com';
        $admin->password = Hash::make('A-long-test-password!');
        $admin->role = $role;
        $admin->is_active = true;
        $admin->two_factor_confirmed_at = now();
        $admin->save();
        return $admin;
    }

    private function signIn(Admin $admin): void
    {
        session()->put([
            'admin_id' => $admin->id,
            'admin_mfa_verified' => true,
            'admin_password_fingerprint' => hash('sha256', $admin->password),
        ]);
    }

    public function test_session_and_mfa_are_required_for_live_updates(): void
    {
        $admin = $this->admin();
        $this->signIn($admin);
        $guard = app(AdminRealtimeSession::class);
        $this->assertSame($admin->id, $guard->requireAdminRoute('admin.dashboard')->id);

        session()->put('admin_mfa_verified', false);
        $this->expectException(HttpException::class);
        $guard->requireAdminRoute('admin.dashboard');
    }

    public function test_role_changes_are_enforced_on_next_poll(): void
    {
        $admin = $this->admin();
        $this->signIn($admin);
        $guard = app(AdminRealtimeSession::class);
        $this->assertSame($admin->id, $guard->requireAdminRoute('admin.notifications.index')->id);

        $admin->role = 'orders_manager';
        $admin->save();
        $this->expectException(HttpException::class);
        $guard->requireAdminRoute('admin.notifications.index');
    }

    public function test_password_changes_invalidate_live_updates(): void
    {
        $admin = $this->admin();
        $this->signIn($admin);
        $admin->password = Hash::make('Another-test-password!');
        $admin->save();

        $this->expectException(HttpException::class);
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.dashboard');
    }
}
