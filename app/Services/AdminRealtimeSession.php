<?php

namespace App\Services;

use App\Models\Admin;

/**
 * Re-check the admin session on every Livewire poll, not just the first page load.
 * Livewire's update endpoint is not itself an admin.* named route.
 */
final class AdminRealtimeSession
{
    public function requireAdminRoute(string $routeName): Admin
    {
        $adminId = session('admin_id');
        $admin = $adminId ? Admin::find($adminId) : null;
        $fingerprint = session('admin_password_fingerprint');

        abort_unless(
            session('admin_mfa_verified') === true
                && $admin !== null
                && $admin->is_active
                && $admin->two_factor_confirmed_at !== null
                && is_string($fingerprint)
                && hash_equals($fingerprint, hash('sha256', $admin->password))
                && $admin->canAccessAdminRoute($routeName),
            403
        );

        return $admin;
    }
}
