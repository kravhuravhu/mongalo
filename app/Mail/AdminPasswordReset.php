<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminPasswordReset extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $token,
        public string $email,
        public string $adminName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reset Your Admin Password | Account Security');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin.password-reset',
            with: [
                'token' => $this->token,
                'email' => $this->email,
                'adminName' => $this->adminName,
            ]
        );
    }
}
