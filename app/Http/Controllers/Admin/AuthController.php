<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminPasswordReset;
use App\Models\Admin;
use App\Services\AdminSecurityMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $admin = Admin::where('email', $request->email)->first();

        if ($admin && $admin->is_active && Hash::check($request->password, $admin->password)) {
            $request->session()->regenerate();
            $request->session()->forget(['admin_mfa_email_otp', 'admin_mfa_email_otp_cooldown']);
            $request->session()->forget([
                'admin_id',
                'admin_name',
                'admin_password_fingerprint',
                'admin_mfa_verified',
            ]);
            $request->session()->put([
                'admin_mfa_pending_id' => $admin->id,
                'admin_mfa_pending_at' => now()->timestamp,
            ]);

            Log::info('Admin password verified; MFA required', [
                'admin_id' => $admin->id,
            ]);

            return $admin->two_factor_confirmed_at
                ? redirect()->route('admin.mfa.challenge')
                : redirect()->route('admin.mfa.setup');
        }

        Log::warning('Admin login failed');

        return back()->withErrors(['email' => 'Invalid credentials'])->withInput();
    }

    public function logout(Request $request)
    {
        Log::info('Admin logged out', [
            'admin_id' => session('admin_id'),
        ]);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /**
     * Change admin password - auto logout on success
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => ['required', 'string', Password::min(12)->uncompromised(), 'confirmed'],
         ]);

        $admin = Admin::find(session('admin_id'));

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => 'Admin not found.',
            ], 404);
        }

        // ─── VERIFY CURRENT PASSWORD ───
        if (!Hash::check($request->current_password, $admin->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        // ─── UPDATE PASSWORD ───
        $admin->update([
            'password' => Hash::make($request->new_password),
        ]);

        Log::info('Admin password changed', [
            'admin_id' => $admin->id,
        ]);

        // ─── INVALIDATE PRIVILEGED SESSION AND RENEW CSRF ───
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully! You will be redirected to login.',
            'logout' => true,
        ]);
    }
    
    /**
     * Send password reset link
     */
    public function forgotPassword(Request $request, AdminSecurityMailer $mailer)
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        // Do not disclose whether an administrator address exists or is disabled.
        $reply = [
            'success' => true,
            'message' => 'If an active admin account matches this address, a password reset email will be sent.',
        ];
        $email = Str::lower(trim($request->string('email')->toString()));
        $admin = Admin::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$admin || !$admin->is_active || !$mailer->available()) {
            return response()->json($reply);
        }

        // Limit mail volume per account, independently of the per-IP route limiter.
        $key = 'admin_password_reset:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return response()->json($reply);
        }
        RateLimiter::hit($key, 60);

        $token = Str::random(64);
        try {
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $admin->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
            // Preserve the branded reset-email Blade view via this mailable.
            Mail::to($admin->email)->send(new AdminPasswordReset($token, $admin->email, $admin->name));
            Log::info('Admin password reset email submitted', ['admin_id' => $admin->id]);
        } catch (\Throwable) {
            // Never log a reset token, raw address or transport exception payload.
            Log::warning('Admin password reset email failed', ['admin_id' => $admin->id]);
        }

        return response()->json($reply);
    }

    /**
     * Display admin password reset form
     */
    public function showResetForm(Request $request, string $token)
    {
        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Process admin password reset
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string', 'max:128'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', Password::min(12)->uncompromised(), 'confirmed'],
        ]);

        $email = Str::lower(trim($request->string('email')->toString()));
        $token = $request->string('token')->toString();
        $adminId = DB::transaction(static function () use ($email, $token, $request) {
            $admin = Admin::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if (!$admin || !$admin->is_active) {
                return null;
            }

            $row = DB::table('password_reset_tokens')
                ->where('email', $admin->email)->lockForUpdate()->first();
            if (!$row || !$row->created_at
                || Carbon::parse($row->created_at)->lt(now()->subMinutes(60))
                || !Hash::check($token, $row->token)) {
                return null;
            }

            // Update and consume the token atomically. Concurrent use is rejected.
            $admin->password = Hash::make($request->input('password'));
            $admin->save();
            DB::table('password_reset_tokens')->where('email', $admin->email)->delete();
            return $admin->id;
        }, 3);

        if (!$adminId) {
            return back()->withErrors(['email' => 'Invalid or expired password reset link.']);
        }

        Log::info('Admin password successfully reset', ['admin_id' => $adminId]);
        return redirect()->route('admin.login')
            ->with('status', 'Your password has been reset successfully. You can now log in.');
    }
}