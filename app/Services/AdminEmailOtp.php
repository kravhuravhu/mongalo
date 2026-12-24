<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Hash;

final class AdminEmailOtp
{
    public const EXPIRES_AFTER_SECONDS = 300;
    public const RESEND_AFTER_SECONDS = 60;
    public const MAX_ATTEMPTS = 5;

    private const SESSION_KEY = 'admin_mfa_email_otp';
    private const COOLDOWN_KEY = 'admin_mfa_email_otp_cooldown';

    public function canSend(Session $session, int $adminId): bool
    {
        $cooldown = $session->get(self::COOLDOWN_KEY);

        return !is_array($cooldown)
            || ($cooldown['admin_id'] ?? null) !== $adminId
            || time() - (int) ($cooldown['sent_at'] ?? 0) >= self::RESEND_AFTER_SECONDS;
    }

    public function retryAfter(Session $session, int $adminId): int
    {
        $cooldown = $session->get(self::COOLDOWN_KEY);
        if (!is_array($cooldown) || ($cooldown['admin_id'] ?? null) !== $adminId) {
            return 0;
        }

        return max(0, self::RESEND_AFTER_SECONDS - (time() - (int) ($cooldown['sent_at'] ?? 0)));
    }

    public function issue(Session $session, int $adminId, string $code): void
    {
        $now = time();
        $session->put(self::COOLDOWN_KEY, ['admin_id' => $adminId, 'sent_at' => $now]);
        $session->put(self::SESSION_KEY, [
            'admin_id' => $adminId,
            'code_hash' => Hash::make($code),
            'expires_at' => $now + self::EXPIRES_AFTER_SECONDS,
            'sent_at' => $now,
            'attempts' => 0,
        ]);
    }

    public function verify(Session $session, int $adminId, string $code): bool
    {
        $challenge = $session->get(self::SESSION_KEY);

        if (!is_array($challenge)
            || ($challenge['admin_id'] ?? null) !== $adminId
            || time() >= (int) ($challenge['expires_at'] ?? 0)
            || (int) ($challenge['attempts'] ?? 0) >= self::MAX_ATTEMPTS
        ) {
            $session->forget(self::SESSION_KEY);
            return false;
        }

        if (Hash::check($code, (string) ($challenge['code_hash'] ?? ''))) {
            $session->forget(self::SESSION_KEY);
            return true;
        }

        $challenge['attempts'] = (int) $challenge['attempts'] + 1;
        if ($challenge['attempts'] >= self::MAX_ATTEMPTS) {
            $session->forget(self::SESSION_KEY);
        } else {
            $session->put(self::SESSION_KEY, $challenge);
        }

        return false;
    }

    public function clear(Session $session): void
    {
        $session->forget([self::SESSION_KEY, self::COOLDOWN_KEY]);
    }
}
