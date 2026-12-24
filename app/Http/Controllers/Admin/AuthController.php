<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:admins,email',
        ]);

        $admin = Admin::where('email', $request->email)->first();
        
        // ─── GENERATE RESET TOKEN ───
        $token = \Illuminate\Support\Str::random(64);
        
        // ─── STORE TOKEN IN DATABASE ───
        \DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        // ─── SEND RESET EMAIL ───
        try {
            \Mail::send('emails.admin.password-reset', [
                'token' => $token,
                'email' => $request->email,
                'adminName' => $admin->name,
            ], function($message) use ($request) {
                $message->to($request->email)
                        ->subject('Reset Your Admin Password - ' . env('PROJECT_NAME', 'The Collective'));
            });

            Log::info('Password reset link sent');

            return response()->json([
                'success' => true,
                'message' => 'Password reset link has been sent to your email.',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send password reset email', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to send reset link. Please try again.',
            ], 500);
        }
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
            'token' => 'required|string',
            'email' => 'required|email|exists:admins,email',
            'password' => ['required', 'string', Password::min(12)->uncompromised(), 'confirmed'],
        ]);

        // Retrieve stored reset token
        $resetRecord = \Illuminate\Support\Facades\DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        // Verify token exists
        if (!$resetRecord) {
            return back()->withErrors([
                'email' => 'Invalid or expired password reset link.',
            ]);
        }

        // Check token expiration (60 minutes)
        if (
            !$resetRecord->created_at ||
            \Illuminate\Support\Carbon::parse($resetRecord->created_at)
                ->lt(now()->subMinutes(60))
        ) {
            \Illuminate\Support\Facades\DB::table('password_reset_tokens')
                ->where('email', $request->email)
                ->delete();

            return back()->withErrors([
                'email' => 'Your password reset link has expired. Please request a new one.',
            ]);
        }

        // Verify the original token against its stored hash
        if (!Hash::check($request->token, $resetRecord->token)) {
            return back()->withErrors([
                'email' => 'Invalid or expired password reset link.',
            ]);
        }

        // Find admin
        $admin = Admin::where('email', $request->email)->first();

        if (!$admin) {
            return back()->withErrors([
                'email' => 'Admin account not found.',
            ]);
        }

        // Update password
        $admin->update([
            'password' => Hash::make($request->password),
        ]);

        // Delete used reset token
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->delete();

        Log::info('Admin password successfully reset', [
            'admin_id' => $admin->id,
        ]);

        return redirect()
            ->route('admin.login')
            ->with('status', 'Your password has been reset successfully. You can now log in.');
    }
}