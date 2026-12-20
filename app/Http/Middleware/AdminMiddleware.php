<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('admin.login');
        }
        $admin = Admin::find(session('admin_id'));
        $fingerprint = session('admin_password_fingerprint');

        if (!$admin || !$fingerprint || !hash_equals($fingerprint, hash('sha256', $admin->password))) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your admin session has expired. Please sign in again.']);
        }
        return $next($request);
    }
}