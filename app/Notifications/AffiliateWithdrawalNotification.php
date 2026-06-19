<?php

namespace App\Notifications;

use App\Models\AffiliateWithdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AffiliateWithdrawalNotification extends Notification
{
    use Queueable;

    public function __construct(public AffiliateWithdrawal $withdrawal) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $subjects = [
            'approved' => 'Penarikan Dana Kamu Disetujui — Jaya PC Jakarta',
            'rejected' => 'Penarikan Dana Kamu Ditolak — Jaya PC Jakarta',
            'paid'     => 'Dana Penarikan Sudah Ditransfer — Jaya PC Jakarta',
        ];

        return (new MailMessage)
            ->subject($subjects[$this->withdrawal->status] ?? 'Update Penarikan Dana — Jaya PC Jakarta')
            ->view('emails.affiliate-withdrawal-status', [
                'user'       => $notifiable,
                'withdrawal' => $this->withdrawal,
            ]);
    }
}
