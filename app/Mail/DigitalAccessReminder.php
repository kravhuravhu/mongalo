<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Send an existing, unexpired entitlement to the original purchaser only. */
final class DigitalAccessReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $bookTitle,
        public readonly string $downloadUrl,
        public readonly CarbonInterface $expiresAt
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your existing digital book download link');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.digital-access-reminder');
    }
}
