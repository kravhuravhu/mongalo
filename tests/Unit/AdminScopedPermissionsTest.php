<?php

namespace Tests\Unit;

use App\Models\Admin;
use Tests\TestCase;

class AdminScopedPermissionsTest extends TestCase
{
    private function adminWithRole(string $role): Admin
    {
        $admin = new Admin();
        $admin->role = $role;
        $admin->is_active = true;
        return $admin;
    }

    public function test_super_admin_can_manage_accounts(): void
    {
        $this->assertTrue($this->adminWithRole('super_admin')->canAccessAdminRoute('admin.admins.store'));
        $this->assertFalse($this->adminWithRole('admin')->canAccessAdminRoute('admin.admins.store'));
    }

    public function test_scoped_roles_cannot_access_unrelated_work(): void
    {
        $orders = $this->adminWithRole('orders_manager');
        $this->assertTrue($orders->canAccessAdminRoute('admin.orders.show'));
        $this->assertFalse($orders->canAccessAdminRoute('admin.settings.update'));
        $this->assertFalse($orders->canAccessAdminRoute('admin.admins.index'));

        $editor = $this->adminWithRole('content_editor');
        $this->assertTrue($editor->canAccessAdminRoute('admin.events.edit'));
        $this->assertFalse($editor->canAccessAdminRoute('admin.orders.update'));

        $support = $this->adminWithRole('support_staff');
        $this->assertTrue($support->canAccessAdminRoute('admin.messages'));
        $this->assertFalse($support->canAccessAdminRoute('admin.cache.clear'));
    }

    public function test_disabled_and_unrecognized_roles_are_denied(): void
    {
        $admin = $this->adminWithRole('orders_manager');
        $admin->is_active = false;
        $this->assertFalse($admin->canAccessAdminRoute('admin.orders.index'));
        $this->assertFalse($this->adminWithRole('something_else')->canAccessAdminRoute('admin.orders.index'));
    }
}
