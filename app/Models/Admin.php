<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use Notifiable;

    public const ROLE_LABELS = [
        'super_admin' => 'Super admin',
        'admin' => 'Admin (full operations)',
        'orders_manager' => 'Orders manager',
        'content_editor' => 'Content editor',
        'support_staff' => 'Support staff',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'encrypted:array',
        'two_factor_confirmed_at' => 'datetime',
        'is_active' => 'boolean',
     ];

    public function isSuperAdmin(): bool
    {
        return $this->is_active && $this->role === 'super_admin';
    }

    public function canAccessAdminRoute(?string $routeName): bool
    {
        if (!$this->is_active || !$routeName) {
            return false;
        }
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($this->role === 'admin') {
            return !str_starts_with($routeName, 'admin.admins.');
        }

        // MFA and password maintenance remain available for all enabled roles.
        if ($routeName === 'admin.dashboard' || $routeName === 'admin.change-password'
            || str_starts_with($routeName, 'admin.security.')) {
            return true;
        }

        return match ($this->role) {
            'orders_manager' => str_starts_with($routeName, 'admin.orders.')
                || $routeName === 'admin.export.orders',
            'content_editor' => str_starts_with($routeName, 'admin.books.')
                || str_starts_with($routeName, 'admin.events.')
                || $routeName === 'admin.export.registrations',
            'support_staff' => str_starts_with($routeName, 'admin.messages')
                || str_starts_with($routeName, 'admin.invites')
                || str_starts_with($routeName, 'admin.baptisms')
                || in_array($routeName, ['admin.export.messages', 'admin.export.baptisms'], true),
            default => false,
        };
    }

    protected $table = 'admins';
}
