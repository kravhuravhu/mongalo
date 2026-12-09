<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FreeResourceRequestConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order->loadMissing('items.book', 'book');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Resource Request Received · ' . $this->order->order_number,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.free-resource-request',
            with: [
                'order' => $this->order,
                'items' => $this->order->items,
            ]
        );
    }
}
