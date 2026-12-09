<?php

namespace App\Mail;

use App\Models\CollectionBatch;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FreeResourceBatchCollection extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public CollectionBatch $batch;

    public function __construct(Order $order, CollectionBatch $batch)
    {
        $this->order = $order->loadMissing('items.book', 'book');
        $this->batch = $batch;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Books Are Ready for Collection · ' . $this->order->order_number,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.free-resource-batch-collection',
            with: [
                'order' => $this->order,
                'batch' => $this->batch,
                'items' => $this->order->items,
            ],
        );
    }
}
