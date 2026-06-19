<?php

namespace App\Notifications;

use App\Models\AffiliateCommission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AffiliateCommissionApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(public AffiliateCommission $commission) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Komisi Kamu Disetujui — Jaya PC Jakarta')
            ->view('emails.affiliate-commission-approved', [
                'user'       => $notifiable,
                'commission' => $this->commission,
            ]);
    }
}
