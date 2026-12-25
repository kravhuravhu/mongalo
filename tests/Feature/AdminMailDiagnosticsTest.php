<?php

namespace Tests\Feature;

use App\Services\AdminMailDiagnostics;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AdminMailDiagnosticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.admin_email', 'private-recipient@example.test');
        config()->set('app.admin_email_explicit', true);
        config()->set('mail.default', 'smtp');
        config()->set('mail.from.address', 'private-sender@example.test');
        config()->set('mail.mailers.smtp.host', 'smtp.example.test');
    }

    public function test_preflight_does_not_send_or_expose_addresses(): void
    {
        Mail::shouldReceive('raw')->never();
        $this->assertSame(0, Artisan::call('admin:mail-check'));
        $output = Artisan::output();
        $this->assertStringContainsString('Configuration only', $output);
        $this->assertStringNotContainsString('private-recipient@example.test', $output);
        $this->assertStringNotContainsString('private-sender@example.test', $output);
    }

    public function test_live_delivery_probe_is_opt_in_and_targets_configured_admin(): void
    {
        Mail::shouldReceive('raw')->once()->andReturn(null);
        $this->assertSame(0, Artisan::call('admin:mail-check', ['--send' => true]));
        $this->assertStringContainsString('Transport accepted', Artisan::output());
    }

    public function test_mail_rejection_reports_only_safe_metadata(): void
    {
        $error = new RuntimeException(
            'Expected response code "250" but got code "550" with message "private-recipient@example.test smtp-password=secret"'
        );
        $result = app(AdminMailDiagnostics::class)->failureMetadata($error);
        $this->assertSame(550, $result['provider_code']);
        $this->assertSame('rejected_or_configuration', $result['provider_status_category']);
        $this->assertStringNotContainsString('private-recipient@example.test', json_encode($result));
        $this->assertStringNotContainsString('smtp-password', json_encode($result));

        Mail::shouldReceive('raw')->once()->andThrow($error);
        $this->assertSame(1, Artisan::call('admin:mail-check', ['--send' => true]));
        $this->assertStringContainsString('550', Artisan::output());
        $this->assertStringNotContainsString('private-recipient@example.test', Artisan::output());
        $this->assertStringNotContainsString('smtp-password', Artisan::output());
    }

    public function test_probe_refuses_missing_admin_email_and_log_fallback(): void
    {
        Mail::shouldReceive('raw')->never();
        config()->set('app.admin_email_explicit', false);
        $this->assertSame(1, Artisan::call('admin:mail-check', ['--send' => true]));

        config()->set('app.admin_email_explicit', true);
        config()->set('mail.default', 'failover');
        config()->set('mail.mailers.failover.mailers', ['smtp', 'log']);
        $this->assertSame(1, Artisan::call('admin:mail-check', ['--send' => true]));
    }
}
