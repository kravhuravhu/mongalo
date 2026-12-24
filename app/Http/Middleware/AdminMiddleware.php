<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('admin_id') || session('admin_mfa_verified') !== true) {
            return redirect()->route('admin.login');
        }
        $admin = Admin::find(session('admin_id'));
        $fingerprint = session('admin_password_fingerprint');

        if (!$admin || !$admin->is_active || !$admin->two_factor_confirmed_at || !$fingerprint || !hash_equals($fingerprint, hash('sha256', $admin->password))) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your admin session has expired. Please sign in again.']);
        }
        abort_unless($admin->canAccessAdminRoute($request->route()?->getName()), 403);
        return $next($request);
    }
}
