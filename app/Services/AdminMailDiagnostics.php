<?php

namespace App\Services;

use Throwable;

/**
 * Safe admin-mail diagnostics. Never record addresses, SMTP exchanges, or raw exceptions.
 */
final class AdminMailDiagnostics
{
    public function configuration(): array
    {
        $recipient = trim((string) config('app.admin_email', ''));
        $sender = trim((string) config('mail.from.address', ''));
        $mailer = (string) config('mail.default', '');
        $transport = (string) config('mail.mailers.'.$mailer.'.transport', $mailer);
        $children = (array) config('mail.mailers.'.$mailer.'.mailers', []);
        $fakeFallback = in_array('log', $children, true) || in_array('array', $children, true);
        $recipientValid = (bool) filter_var($recipient, FILTER_VALIDATE_EMAIL);
        $senderValid = (bool) filter_var($sender, FILTER_VALIDATE_EMAIL);
        $recipientExplicit = (bool) config('app.admin_email_explicit', false);
        $liveTransport = !in_array($transport, ['', 'log', 'array'], true);
        $smtpHostSet = filled(config('mail.mailers.smtp.host'));

        return [
            // Recipient used only by the explicit --send path; never print or log this field.
            'recipient' => $recipient,
            'recipient_valid' => $recipientValid,
            'recipient_explicit' => $recipientExplicit,
            'sender_valid' => $senderValid,
            'recipient_is_sender' => $recipientValid && strcasecmp($recipient, $sender) === 0,
            'mailer' => $mailer,
            'transport' => $transport,
            'non_delivery_fallback' => $fakeFallback,
            'smtp_host_set' => $smtpHostSet,
            'smtp_username_set' => filled(config('mail.mailers.smtp.username')),
            'smtp_password_set' => filled(config('mail.mailers.smtp.password')),
            'smtp_url_override' => filled(config('mail.mailers.smtp.url')),
            'ready' => $recipientValid && $recipientExplicit && $senderValid && $liveTransport
                && !$fakeFallback && ($transport !== 'smtp' || $smtpHostSet),
        ];
    }

    /** Only finite, non-sensitive data; do not include getMessage() or getDebug(). */
    public function failureMetadata(Throwable $error): array
    {
        $status = null;
        $current = $error;
        for ($depth = 0; $depth < 4 && $current !== null; $depth++, $current = $current->getPrevious()) {
            $code = $current->getCode();
            if (is_numeric($code) && (int) $code >= 400 && (int) $code <= 599) {
                $status = (int) $code;
                break;
            }
            // Symfony SMTP exceptions may have exception code 0 but contain 'got code "550"'.
            // Extract digits only; never persist or print the surrounding response body.
            if (preg_match('/\bgot\s+(?:response\s+)?code\s+"?([45]\d{2})\b/i', $current->getMessage(), $m)) {
                $status = (int) $m[1];
                break;
            }
        }
        $check = $this->configuration();

        return [
            'failure_class' => substr(class_basename($error), 0, 100),
            'provider_code' => $status,
            'provider_status_category' => $status === null ? 'unknown'
                : ($status < 500 ? 'temporary_or_rate_limited' : 'rejected_or_configuration'),
            'mail_driver' => $check['mailer'],
            'admin_recipient_valid' => $check['recipient_valid'],
            'admin_recipient_explicit' => $check['recipient_explicit'],
            'sender_valid' => $check['sender_valid'],
            'non_delivery_fallback' => $check['non_delivery_fallback'],
        ];
    }
}
