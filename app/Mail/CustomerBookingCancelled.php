<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerBookingCancelled extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public EventRegistration $registration, public Event $event) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Event Booking Cancelled | ' . $this->event->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.customer.booking-cancelled');
    }
}
