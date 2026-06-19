<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AffiliateStatusNotification extends Notification
{
    use Queueable;

    public function __construct(public string $status) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->status === 'active'
                ? 'Selamat! Pendaftaran Affiliate Kamu Disetujui — Jaya PC Jakarta'
                : 'Update Status Affiliate Kamu — Jaya PC Jakarta')
            ->view('emails.affiliate-status', [
                'user'   => $notifiable,
                'status' => $this->status,
            ]);
    }
}
