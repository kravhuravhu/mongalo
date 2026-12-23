<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class MfaController extends Controller
{
    private const PENDING_TTL_SECONDS = 600;

    public function showSetup(Request $request)
    {
        $admin = $this->pendingAdmin($request);

        if (!$admin) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your sign-in attempt expired. Please sign in again.']);
        }

        if ($admin->two_factor_confirmed_at) {
            return redirect()->route('admin.mfa.challenge');
        }

        if (!$admin->two_factor_secret) {
            $admin->two_factor_secret = (new Google2FA())->generateSecretKey();
            $admin->two_factor_recovery_codes = null;
            $admin->save();
        }

        $secret = $admin->two_factor_secret;
        $issuer = config('app.name', 'Blood Water Spirit');
        $label = $issuer.':'.$admin->email;
        $otpauthUri = 'otpauth://totp/'.rawurlencode($label)
            .'?secret='.rawurlencode($secret)
            .'&issuer='.rawurlencode($issuer)
            .'&digits=6&period=30';

        return view('admin.auth.mfa-setup', [
            'secret' => $secret,
            'otpauthUri' => $otpauthUri,
        ]);
    }

    public function confirmSetup(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $admin = $this->pendingAdmin($request);

        if (!$admin || $admin->two_factor_confirmed_at || !$admin->two_factor_secret) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your MFA setup session expired. Please sign in again.']);
        }

        if (!(new Google2FA())->verifyKey($admin->two_factor_secret, $request->string('code')->toString(), 1)) {
            return back()->withErrors(['code' => 'The authenticator code is invalid or expired.'])->withInput();
        }

        $plainCodes = $this->generateRecoveryCodes();
        $admin->two_factor_recovery_codes = array_map(
            static fn (string $code) => Hash::make($code),
            $plainCodes
        );
        $admin->two_factor_confirmed_at = now();
        $admin->save();

        $this->completeLogin($request, $admin);
        Log::info('Admin MFA enrolled', ['admin_id' => $admin->id]);

        return view('admin.auth.mfa-recovery-codes', ['recoveryCodes' => $plainCodes]);
    }

    public function showChallenge(Request $request)
    {
        $admin = $this->pendingAdmin($request);

        if (!$admin) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your sign-in attempt expired. Please sign in again.']);
        }

        if (!$admin->two_factor_confirmed_at || !$admin->two_factor_secret) {
            return redirect()->route('admin.mfa.setup');
        }

        return view('admin.auth.mfa-challenge');
    }

    public function verifyChallenge(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:32']]);
        $admin = $this->pendingAdmin($request);

        if (!$admin || !$admin->two_factor_confirmed_at || !$admin->two_factor_secret) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your sign-in attempt expired. Please sign in again.']);
        }

        $code = strtoupper(trim($request->string('code')->toString()));
        $totpValid = preg_match('/^\d{6}$/', $code) === 1
            && (new Google2FA())->verifyKey($admin->two_factor_secret, $code, 1);
        $recoveryValid = !$totpValid && $this->consumeRecoveryCode($admin, $code);

        if (!$totpValid && !$recoveryValid) {
            Log::warning('Admin MFA verification failed', ['admin_id' => $admin->id]);
            return back()->withErrors(['code' => 'The authenticator or recovery code is invalid.'])->withInput();
        }

        $this->completeLogin($request, $admin);
        Log::info('Admin MFA verified', ['admin_id' => $admin->id]);

        return redirect()->route('admin.dashboard');
    }

    private function pendingAdmin(Request $request): ?Admin
    {
        $adminId = $request->session()->get('admin_mfa_pending_id');
        $pendingAt = (int) $request->session()->get('admin_mfa_pending_at', 0);

        if (!$adminId || !$pendingAt || (time() - $pendingAt) > self::PENDING_TTL_SECONDS) {
            $request->session()->forget(['admin_mfa_pending_id', 'admin_mfa_pending_at']);
            return null;
        }

        return Admin::find($adminId);
    }

    private function completeLogin(Request $request, Admin $admin): void
    {
        $request->session()->regenerate();
        $request->session()->forget(['admin_mfa_pending_id', 'admin_mfa_pending_at']);
        $request->session()->put([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'admin_password_fingerprint' => hash('sha256', $admin->password),
            'admin_mfa_verified' => true,
        ]);
    }

    private function generateRecoveryCodes(): array
    {
        return array_map(
            static fn () => Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)),
            range(1, 8)
        );
    }

    private function consumeRecoveryCode(Admin $admin, string $candidate): bool
    {
        $hashes = $admin->two_factor_recovery_codes ?? [];

        foreach ($hashes as $index => $hash) {
            if (Hash::check($candidate, $hash)) {
                unset($hashes[$index]);
                $admin->two_factor_recovery_codes = array_values($hashes);
                $admin->save();
                return true;
            }
        }

        return false;
    }
}