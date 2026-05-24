<?php

namespace App\Mail;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pembayaran Pesanan #' . $this->order->order_number . ' Dikonfirmasi');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-confirmed');
    }

    public function attachments(): array
    {
        $pdf = Pdf::loadView('invoice', ['order' => $this->order])
            ->setPaper('a4', 'portrait');

        return [
            Attachment::fromData(
                fn () => $pdf->output(),
                "Invoice-{$this->order->order_number}.pdf"
            )->withMime('application/pdf'),
        ];
    }
}
