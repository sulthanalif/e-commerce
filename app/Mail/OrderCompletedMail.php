<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderCompletedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pesanan #' . $this->order->order_number . ' Selesai — Terima Kasih!');
    }

    public function content(): Content
    {
        $reviewUrl = $this->order->user_id
            ? url('/order/' . $this->order->order_number)
            : url('/order/' . $this->order->order_number . '?token=' . $this->order->access_token);

        return new Content(
            view: 'emails.order-completed',
            with: ['reviewUrl' => $reviewUrl],
        );
    }
}
