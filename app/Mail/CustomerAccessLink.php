<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerAccessLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $kind,
        public string $name,
        public string $reference,
        public string $accessUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'order'
            ? 'Your Secure Order Status Link | Account Service'
            : 'Your Secure Event Booking Link | Account Service');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.customer.access-link');
    }
}
