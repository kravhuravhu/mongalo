<?php

namespace Tests\Unit;

use App\Services\AdminEmailOtp;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Tests\TestCase;

class AdminEmailOtpTest extends TestCase
{
    private function sessionStore(): Store
    {
        $session = new Store('test-session', new ArraySessionHandler(60));
        $session->start();
        return $session;
    }

    public function test_email_code_is_one_time_and_bound_to_the_admin(): void
    {
        $otp = new AdminEmailOtp();
        $session = $this->sessionStore();
        $otp->issue($session, 12, '083941');

        $this->assertFalse($otp->verify($session, 13, '083941'));
        $otp->issue($session, 12, '083941');
        $this->assertTrue($otp->verify($session, 12, '083941'));
        $this->assertFalse($otp->verify($session, 12, '083941'));
    }

    public function test_email_code_expires_and_is_not_resendable_within_a_minute(): void
    {
        $otp = new AdminEmailOtp();
        $session = $this->sessionStore();
        $otp->issue($session, 12, '123456');

        $this->assertFalse($otp->canSend($session, 12));
        $this->assertGreaterThan(0, $otp->retryAfter($session, 12));
        $challenge = $session->get('admin_mfa_email_otp');
        $challenge['expires_at'] = time() - 1;
        $session->put('admin_mfa_email_otp', $challenge);
        $this->assertFalse($otp->verify($session, 12, '123456'));
        // OTP expiry must not bypass the independent resend cooldown.
        $this->assertFalse($otp->canSend($session, 12));

        $cooldown = $session->get('admin_mfa_email_otp_cooldown');
        $cooldown['sent_at'] = time() - AdminEmailOtp::RESEND_AFTER_SECONDS;
        $session->put('admin_mfa_email_otp_cooldown', $cooldown);
        $this->assertTrue($otp->canSend($session, 12));
        $this->assertSame(0, $otp->retryAfter($session, 12));
    }

    public function test_email_code_is_disabled_after_five_wrong_attempts(): void
    {
        $otp = new AdminEmailOtp();
        $session = $this->sessionStore();
        $otp->issue($session, 12, '000007');

        for ($i = 0; $i < AdminEmailOtp::MAX_ATTEMPTS; $i++) {
            $this->assertFalse($otp->verify($session, 12, '987654'));
        }

        $this->assertFalse($otp->verify($session, 12, '000007'));
        $this->assertFalse($otp->canSend($session, 12));
    }
}
