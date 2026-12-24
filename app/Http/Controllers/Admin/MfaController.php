<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AdminEmailOtp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class MfaController extends Controller
{
    private const PENDING_TTL_SECONDS = 600;

    public function showSetup(Request $request)
    {
        $admin = $this->pendingAdmin($request);

        if (!$admin) {
            return $this->expiredLogin();
        }

        if ($admin->two_factor_confirmed_at) {
            return redirect()->route('admin.mfa.challenge');
        }

        try {
            $secret = $admin->two_factor_secret;
        } catch (DecryptException) {
            // An unconfirmed setup can be restarted, but a confirmed factor cannot.
            Log::warning('Unconfirmed admin MFA setup could not be decrypted', ['admin_id' => $admin->id]);
            $secret = null;
            $admin->two_factor_secret = null;
            $admin->two_factor_recovery_codes = null;
            $admin->save();
        }

        if (!$secret) {
            $secret = (new Google2FA())->generateSecretKey();
            $admin->two_factor_secret = $secret;
            $admin->two_factor_recovery_codes = null;
            $admin->save();
        }

        $issuer = config('app.name', 'Blood Water Spirit');
        $label = $issuer.':'.$admin->email;
        $otpauthUri = 'otpauth://totp/'.rawurlencode($label)
            .'?secret='.rawurlencode($secret)
            .'&issuer='.rawurlencode($issuer)
            .'&digits=6&period=30';

        $qrCode = null;
        try {
            $renderer = new ImageRenderer(new RendererStyle(240), new SvgImageBackEnd());
            $svg = (new Writer($renderer))->writeString($otpauthUri);
            $qrCode = 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (\Throwable) {
            // Manual key entry remains available if XMLWriter is not installed.
            Log::warning('Admin MFA QR generation unavailable', ['admin_id' => $admin->id]);
        }

        return view('admin.auth.mfa-setup', [
            'secret' => $secret,
            'otpauthUri' => $otpauthUri,
            'qrCode' => $qrCode,
        ]);
    }

    public function confirmSetup(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $admin = $this->pendingAdmin($request);

        if (!$admin || $admin->two_factor_confirmed_at) {
            return $this->expiredLogin();
        }

        try {
            $secret = $admin->two_factor_secret;
        } catch (DecryptException) {
            Log::warning('Admin MFA setup secret unreadable', ['admin_id' => $admin->id]);
            return redirect()->route('admin.mfa.setup')
                ->withErrors(['code' => 'The setup key is unavailable. Please scan the new code.']);
        }

        if (!$secret || !(new Google2FA())->verifyKey($secret, $request->string('code')->toString(), 1)) {
            return back()->withErrors(['code' => 'The authenticator code is invalid or expired.']);
        }

        return $this->finishEnrollment($request, $admin, 'authenticator');
    }

    public function showChallenge(Request $request)
    {
        $admin = $this->pendingAdmin($request);

        if (!$admin) {
            return $this->expiredLogin();
        }

        if (!$admin->two_factor_confirmed_at) {
            return redirect()->route('admin.mfa.setup');
        }

        // A missing or unreadable authenticator key must not block email verification.
        try {
            $hasAuthenticator = (bool) $admin->two_factor_secret;
        } catch (DecryptException) {
            $hasAuthenticator = false;
            Log::warning('Admin authenticator data unreadable', ['admin_id' => $admin->id]);
        }

        return view('admin.auth.mfa-challenge', compact('hasAuthenticator'));
    }

    public function verifyChallenge(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'method' => ['nullable', 'in:authenticator,recovery'],
        ]);
        $admin = $this->pendingAdmin($request);

        if (!$admin || !$admin->two_factor_confirmed_at) {
            return $this->expiredLogin();
        }

        $code = strtoupper(trim($request->string('code')->toString()));

        $method = $request->input('method', 'authenticator');
        try {
            if ($method === 'recovery') {
                $valid = $this->consumeRecoveryCode($admin, $code);
            } else {
                $secret = $admin->two_factor_secret;
                $valid = $secret && preg_match('/^\d{6}$/', $code) === 1
                    && (new Google2FA())->verifyKey($secret, $code, 1);
            }
        } catch (DecryptException) {
            Log::warning('Admin MFA data unreadable', ['admin_id' => $admin->id]);
            return back()->withErrors([
                'code' => 'This verification method is unavailable. Use email verification instead.',
            ])->withInput($request->only('method'));
        }

        if (!$valid) {
            Log::warning('Admin MFA verification failed', ['admin_id' => $admin->id]);
            return back()->withErrors(['code' => 'The verification code is invalid or expired.'])
                ->withInput($request->only('method'));
        }

        $this->completeLogin($request, $admin);
        Log::info('Admin MFA verified', ['admin_id' => $admin->id, 'method' => $method]);

        return redirect()->route('admin.dashboard');
    }

    public function sendEmailCode(Request $request, AdminEmailOtp $otp)
    {
        $admin = $this->pendingAdmin($request);

        if (!$admin) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Your session expired. Please sign in again.', 'redirect' => route('admin.login')], 401);
            }
            return $this->expiredLogin();
        }

        if (!$otp->canSend($request->session(), (int) $admin->id)) {
            return $this->emailSendResponse($request, false, 'Please wait before requesting another code.', 429, $otp->retryAfter($request->session(), (int) $admin->id));
        }

        if (!$this->securityMailAvailable()) {
            return $this->emailSendResponse($request, false, 'Email verification requires a configured mail delivery service.', 503);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::send('emails.admin.mfa-otp', [
                'adminName' => $admin->name,
                'code' => $code,
            ], static function ($message) use ($admin) {
                $message->to($admin->email)
                    ->subject('Your Verification Code | Account Security');
            });
        } catch (\Throwable) {
            Log::error('Admin MFA email code delivery failed', ['admin_id' => $admin->id]);
            return $this->emailSendResponse($request, false, 'Email delivery is unavailable. Please try again later.', 503);
        }

        $otp->issue($request->session(), (int) $admin->id, $code);
        Log::info('Admin MFA email code requested', ['admin_id' => $admin->id]);

        return $this->emailSendResponse($request, true, 'Your verification code was sent to your administrator email address.');
    }

    private function emailSendResponse(Request $request, bool $success, string $message, int $status = 200, int $retryAfter = 0)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'retry_after' => $retryAfter,
            ], $status);
        }

        return $success
            ? back()->with('email_otp_sent', true)
            : back()->withErrors(['email_otp' => $message]);
    }

    public function verifyEmailCode(Request $request, AdminEmailOtp $otp)
    {
        $request->validate(['email_code' => ['required', 'digits:6']]);
        $admin = $this->pendingAdmin($request);

        if (!$admin) {
            return $this->expiredLogin();
        }

        if (!$otp->verify($request->session(), (int) $admin->id, $request->string('email_code')->toString())) {
            Log::warning('Admin MFA email verification failed', ['admin_id' => $admin->id]);
            return back()->withErrors(['email_code' => 'The email code is invalid, expired or has been used.']);
        }

        if (!$admin->two_factor_confirmed_at) {
            $admin->two_factor_secret = null;
            return $this->finishEnrollment($request, $admin, 'email');
        }

        try {
            // A successful email factor permits safe re-enrollment of unreadable old keys.
            $admin->two_factor_secret;
            $admin->two_factor_recovery_codes;
        } catch (DecryptException) {
            Log::warning('Admin MFA requires re-enrollment after email verification', [
                'admin_id' => $admin->id,
            ]);
            $admin->two_factor_secret = null;
            $admin->two_factor_recovery_codes = null;
            $admin->two_factor_confirmed_at = null;
            $admin->save();
            $request->session()->put('admin_mfa_pending_at', now()->timestamp);

            return redirect()->route('admin.mfa.setup')
                ->with('status', 'Your old authenticator data could not be read. Set up a new method to continue.');
        }

        $this->completeLogin($request, $admin);
        Log::info('Admin MFA verified', ['admin_id' => $admin->id, 'method' => 'email']);

        return redirect()->route('admin.dashboard');
    }

    private function finishEnrollment(Request $request, Admin $admin, string $method)
    {
        $plainCodes = $this->generateRecoveryCodes();
        $admin->two_factor_recovery_codes = array_map(
            static fn (string $code) => Hash::make($code),
            $plainCodes
        );
        $admin->two_factor_confirmed_at = now();
        $admin->save();

        $emailed = false;
        try {
            if (!$this->securityMailAvailable()) {
                throw new \RuntimeException('A delivery mail transport is required.');
            }
            Mail::send('emails.admin.mfa-enabled', [
                'adminName' => $admin->name,
                'method' => $method,
                'recoveryCodes' => $plainCodes,
            ], static function ($message) use ($admin) {
                $message->to($admin->email)
                    ->subject('Two-Factor Authentication Enabled | Account Security');
            });
            $emailed = true;
        } catch (\Throwable) {
            // Never log plaintext recovery codes or the mail exception payload.
            Log::error('Admin MFA recovery email delivery failed', ['admin_id' => $admin->id]);
        }

        $this->completeLogin($request, $admin);
        Log::info('Admin MFA enrolled', ['admin_id' => $admin->id, 'method' => $method]);

        return response()->view('admin.auth.mfa-recovery-codes', [
            'recoveryCodes' => $plainCodes,
            'recoveryEmailSent' => $emailed,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function pendingAdmin(Request $request): ?Admin
    {
        $adminId = $request->session()->get('admin_mfa_pending_id');
        $pendingAt = (int) $request->session()->get('admin_mfa_pending_at', 0);

        if (!$adminId || !$pendingAt || (time() - $pendingAt) > self::PENDING_TTL_SECONDS) {
            $request->session()->forget(['admin_mfa_pending_id', 'admin_mfa_pending_at']);
            app(AdminEmailOtp::class)->clear($request->session());
            return null;
        }

        $admin = Admin::find($adminId);
        if (!$admin || !$admin->is_active) {
            $request->session()->forget(['admin_mfa_pending_id', 'admin_mfa_pending_at']);
            app(AdminEmailOtp::class)->clear($request->session());
            return null;
        }

        return $admin;
    }

    private function completeLogin(Request $request, Admin $admin): void
    {
        $request->session()->regenerate();
        $request->session()->forget(['admin_mfa_pending_id', 'admin_mfa_pending_at']);
        app(AdminEmailOtp::class)->clear($request->session());
        $request->session()->put([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'admin_password_fingerprint' => hash('sha256', $admin->password),
            'admin_mfa_verified' => true,
        ]);
    }

    private function securityMailAvailable(?string $name = null, int $depth = 0): bool
    {
        $name ??= config('mail.default');
        if (!$name || $depth > 5) {
            return false;
        }

        $transport = config('mail.mailers.'.$name.'.transport', $name);
        if (in_array($transport, ['log', 'array'], true)) {
            return false;
        }

        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $fallbacks = config('mail.mailers.'.$name.'.mailers', []);
            if (!is_array($fallbacks) || $fallbacks === []) {
                return false;
            }
            foreach ($fallbacks as $fallback) {
                if (!is_string($fallback) || !$this->securityMailAvailable($fallback, $depth + 1)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function expiredLogin()
    {
        return redirect()->route('admin.login')
            ->withErrors(['email' => 'Your sign-in attempt expired. Please sign in again.']);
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
        return DB::transaction(static function () use ($admin, $candidate) {
            $locked = Admin::query()->whereKey($admin->getKey())->lockForUpdate()->firstOrFail();
            $hashes = $locked->two_factor_recovery_codes ?? [];

            foreach ($hashes as $index => $hash) {
                if (Hash::check($candidate, $hash)) {
                    unset($hashes[$index]);
                    $locked->two_factor_recovery_codes = array_values($hashes);
                    $locked->save();
                    return true;
                }
            }

            return false;
        });
    }
}
