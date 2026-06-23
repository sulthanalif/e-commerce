<?php

namespace App\Mail;

use App\Models\ClipperSubmission;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClipperStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ClipperSubmission $submission,
        public User $user,
        public string $event  // 'approved' | 'rejected' | 'paid' | 'flagged'
    ) {}

    public function envelope(): Envelope
    {
        $label = match ($this->event) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'paid'     => 'Pembayaran Diterima',
            'flagged'  => 'Perlu Perhatian',
            default    => 'Diperbarui',
        };

        return new Envelope(
            subject: '[Clipper] ' . $this->submission->title . ' — ' . $label
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.clipper-status');
    }
}
