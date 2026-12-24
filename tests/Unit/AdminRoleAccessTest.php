<?php

namespace Tests\Unit;

use App\Models\Admin;
use Tests\TestCase;

class AdminRoleAccessTest extends TestCase
{
    public function test_only_active_super_admins_can_manage_admin_accounts(): void
    {
        $admin = new Admin();
        $admin->role = 'super_admin';
        $admin->is_active = true;
        $this->assertTrue($admin->isSuperAdmin());

        $admin->role = 'admin';
        $this->assertFalse($admin->isSuperAdmin());

        $admin->role = 'super_admin';
        $admin->is_active = false;
        $this->assertFalse($admin->isSuperAdmin());
    }
}
