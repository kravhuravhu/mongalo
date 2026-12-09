<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order->loadMissing('items.book', 'book');
    }

    public function envelope(): Envelope
    {
        $count = $this->order->items->count();
        $label = $count > 1
            ? ($this->order->book->title ?? 'Your Order') . ' (+' . ($count - 1) . ' more)'
            : ($this->order->book->title ?? 'Your Order');

        return new Envelope(
            subject: 'Order Confirmation: ' . $label,
        );
    }

    public function content(): Content
    {
        $digitalItems = $this->order->items->filter(fn ($i) => $i->edition === 'digital' && $i->download_token);

        return new Content(
            view: 'emails.order-confirmation',
            with: [
                'order' => $this->order,
                'book' => $this->order->book,
                'items' => $this->order->items,
                'digitalItems' => $digitalItems,
                'downloadUrl' => route('payment.download', $this->order->download_token),
                'orderNumber' => $this->order->order_number,
                'buyerName' => $this->order->buyer_name,
                'buyerEmail' => $this->order->buyer_email,
            ]
        );
    }
}