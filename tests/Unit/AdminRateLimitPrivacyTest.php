<?php

namespace Tests\Unit;

use App\Http\Middleware\RateLimitMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Mockery;
use Tests\TestCase;

class AdminRateLimitPrivacyTest extends TestCase
{
    public function test_rate_limit_logs_exclude_reset_tokens_and_personal_details(): void
    {
        config(['app.rate_limits.enabled' => true, 'app.rate_limits.login' => 1]);
        $email = 'admin@example.com';
        $ip = '192.0.2.3';
        $key = 'rate_limit_login_'.md5($email.'_'.$ip);
        RateLimiter::hit($key, 60);
        $request = Request::create(
            'http://admin.localhost/reset-password/secret-reset-token?email='.$email,
            'POST', ['email' => $email], server: ['REMOTE_ADDR' => $ip]
        );
        $request->headers->set('Accept', 'application/json');

        Log::shouldReceive('warning')->once()->withArgs(function ($message, $details) {
            return $message === 'Rate limit exceeded'
                && !array_key_exists('url', $details)
                && !array_key_exists('ip', $details)
                && !array_key_exists('user_agent', $details)
                && !str_contains(json_encode($details), 'secret-reset-token')
                && !str_contains(json_encode($details), 'admin@example.com');
        });

        $response = (new RateLimitMiddleware())->handle($request, fn () => response('OK'), 'login');
        $this->assertSame(429, $response->getStatusCode());
    }
}
