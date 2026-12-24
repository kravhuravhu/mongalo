<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Read-only mail preflight: never displays email addresses, tokens or passwords.
Artisan::command('admin:mail-check', function () {
    $recipient = (string) config('app.admin_email', '');
    $sender = (string) config('mail.from.address', '');
    $transport = (string) config('mail.default', '');
    $validRecipient = (bool) filter_var($recipient, FILTER_VALIDATE_EMAIL);
    $validSender = (bool) filter_var($sender, FILTER_VALIDATE_EMAIL);
    $realTransport = !in_array($transport, ['', 'array', 'log'], true);

    $this->line('Admin recipient: ' . ($validRecipient ? 'configured' : 'MISSING OR INVALID'));
    $this->line('Sender address: ' . ($validSender ? 'configured' : 'MISSING OR INVALID'));
    $this->line('Mail transport: ' . ($realTransport ? $transport : 'NOT A LIVE TRANSPORT'));
    $this->warn('This checks configuration, not delivery. Verify sender-domain approval and recipient restrictions with your mail provider.');

    return ($validRecipient && $validSender && $realTransport) ? 0 : 1;
})->purpose('Check admin registration alert mail configuration without exposing credentials.');

// ─── SCHEDULED CACHE CLEANUP ───
Schedule::command('cache:clear-all --keep-session')->daily();

// ─── SCHEDULED CACHE WARMING ───
Schedule::command('cache:warm')->hourly();

// ─── SCHEDULED OLD CACHE CLEANUP ───
Schedule::command('cache:prune-stale-tags')->daily();