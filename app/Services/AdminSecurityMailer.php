<?php

namespace App\Services;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

final class AdminSecurityMailer
{
    public function available(?string $name = null, int $depth = 0): bool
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
                if (!is_string($fallback) || !$this->available($fallback, $depth + 1)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function ensureAvailable(): void
    {
        if (!$this->available()) {
            throw new RuntimeException('Configure a real email delivery transport before sending security emails.');
        }
    }

    public function sendInvitation(Admin $admin): void
    {
        $this->ensureAvailable();
        $token = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $admin->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );
        $url = route('admin.reset-password', ['token' => $token, 'email' => $admin->email]);

        Mail::send('emails.admin.invitation', [
            'adminName' => $admin->name,
            'url' => $url,
        ], static function ($message) use ($admin) {
            $message->to($admin->email)
                ->subject('Your Admin Account Invitation | Account Security');
        });
    }

    public function sendMfaResetNotice(Admin $admin): void
    {
        $this->ensureAvailable();
        Mail::send('emails.admin.mfa-reset', [
            'adminName' => $admin->name,
        ], static function ($message) use ($admin) {
            $message->to($admin->email)
                ->subject('Your Two-Factor Authentication Was Reset | Account Security');
        });
    }

    public function sendRecoveryCodes(Admin $admin, array $codes): void
    {
        $this->ensureAvailable();
        Mail::send('emails.admin.recovery-updated', [
            'adminName' => $admin->name,
            'recoveryCodes' => $codes,
        ], static function ($message) use ($admin) {
            $message->to($admin->email)
                ->subject('Your New Recovery Codes | Account Security');
        });
    }
}
