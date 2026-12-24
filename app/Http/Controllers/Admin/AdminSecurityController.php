<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AdminSecurityMailer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminSecurityController extends Controller
{
    public function index(Request $request)
    {
        $admin = Admin::findOrFail($request->session()->get('admin_id'));
        try {
            $authenticatorConfigured = (bool) $admin->two_factor_secret;
        } catch (DecryptException) {
            $authenticatorConfigured = false;
        }
        return view('admin.security.index', compact('admin', 'authenticatorConfigured'));
    }

    public function resetAuthenticator(Request $request)
    {
        $request->validate(['current_password' => ['required', 'string']]);
        $admin = Admin::findOrFail($request->session()->get('admin_id'));
        if (!Hash::check($request->input('current_password'), $admin->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $admin->two_factor_secret = null;
        $admin->two_factor_recovery_codes = null;
        $admin->two_factor_confirmed_at = null;
        $admin->save();
        Log::warning('Admin MFA enrollment restarted', ['admin_id' => $admin->id]);

        // Drop the privileged session. Enrollment is required before access returns.
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put([
            'admin_mfa_pending_id' => $admin->id,
            'admin_mfa_pending_at' => now()->timestamp,
        ]);

        return redirect()->route('admin.mfa.setup')
            ->with('status', 'Your previous recovery codes were revoked. Set up verification again.');
    }

    public function regenerateRecoveryCodes(Request $request, AdminSecurityMailer $mailer)
    {
        $request->validate(['current_password' => ['required', 'string']]);
        $admin = Admin::findOrFail($request->session()->get('admin_id'));
        if (!Hash::check($request->input('current_password'), $admin->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $codes = array_map(
            static fn () => Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)),
            range(1, 8)
        );
        $admin->two_factor_recovery_codes = array_map(static fn (string $code) => Hash::make($code), $codes);
        $admin->save();
        Log::info('Admin recovery codes rotated', ['admin_id' => $admin->id]);

        $emailed = false;
        try {
            $mailer->sendRecoveryCodes($admin, $codes);
            $emailed = true;
        } catch (\Throwable) {
            Log::warning('Admin recovery codes email unavailable', ['admin_id' => $admin->id]);
        }

        return response()->view('admin.auth.mfa-recovery-codes', [
            'recoveryCodes' => $codes,
            'recoveryEmailSent' => $emailed,
        ])->header('Cache-Control', 'no-store, private');
    }
}
