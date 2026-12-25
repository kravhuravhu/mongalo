<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Read-only by default. --send explicitly sends a single plaintext test to ADMIN_EMAIL.
Artisan::command('admin:mail-check {--send : Send exactly one test email to the configured administrator}', function (\App\Services\AdminMailDiagnostics $diagnostics) {
    $check = $diagnostics->configuration();
    $this->line('Admin recipient: ' . ($check['recipient_valid'] ? 'valid' : 'MISSING OR INVALID'));
    $this->line('ADMIN_EMAIL explicit: ' . ($check['recipient_explicit'] ? 'yes' : 'no - falling back to sender'));
    $this->line('Sender address: ' . ($check['sender_valid'] ? 'valid' : 'MISSING OR INVALID'));
    $this->line('Mailer: ' . $check['mailer']);
    $this->line('Transport: ' . $check['transport']);
    $this->line('Non-delivery fallback: ' . ($check['non_delivery_fallback'] ? 'YES (unsafe for proof of delivery)' : 'no'));
    if ($check['recipient_is_sender']) {
        $this->warn('Admin recipient equals the sender address. Verify this mailbox is an intended recipient.');
    }
    if ($check['transport'] === 'smtp') {
        $this->line('SMTP host: ' . ($check['smtp_host_set'] ? 'configured' : 'MISSING'));
        $this->line('SMTP username: ' . ($check['smtp_username_set'] ? 'configured' : 'not set'));
        $this->line('SMTP password: ' . ($check['smtp_password_set'] ? 'configured' : 'not set'));
        $this->line('SMTP URL override: ' . ($check['smtp_url_override'] ? 'yes' : 'no'));
    }
    if (!$check['ready']) {
        $this->error('Mail preflight failed. Check ADMIN_EMAIL, MAIL_FROM_ADDRESS and MAIL_MAILER before sending.');
        return 1;
    }
    if (!$this->option('send')) {
        $this->warn('Configuration only: this does not prove delivery. Pass --send to send one test to ADMIN_EMAIL.');
        return 0;
    }

    try {
        \Illuminate\Support\Facades\Mail::raw(
            'This is a one-time mail transport test from the administrator diagnostics command. No order or customer information is included.',
            static function ($message) use ($check) {
                $message->to($check['recipient'])->subject('Admin mail transport test');
            }
        );
        $this->info('Transport accepted the test message. Check the admin inbox and provider logs; acceptance is not delivery proof.');
        return 0;
    } catch (\Throwable $e) {
        $metadata = $diagnostics->failureMetadata($e);
        $this->error('Mail transport rejected the test message.');
        $this->line('Failure class: ' . $metadata['failure_class']);
        $this->line('Transport status code: ' . ($metadata['provider_code'] ?? 'not available'));
        $this->line('Status category: ' . $metadata['provider_status_category']);
        $this->warn('No provider response text or credentials are displayed. Match this attempt to your provider console.');
        return 1;
    }
})->purpose('Diagnose administrator email configuration; optionally send a safe delivery probe.');

// ─── SCHEDULED CACHE CLEANUP ───
Schedule::command('cache:clear-all --keep-session')->daily();

// ─── SCHEDULED CACHE WARMING ───
Schedule::command('cache:warm')->hourly();

// ─── SCHEDULED OLD CACHE CLEANUP ───
Schedule::command('cache:prune-stale-tags')->daily();