<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class JobApplicationStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        $statusLabel = match ($this->application->status) {
            'reviewing' => 'Sedang Ditinjau',
            'accepted'  => 'Diterima',
            'rejected'  => 'Tidak Lolos Seleksi',
            default     => 'Diperbarui',
        };

        return new Envelope(
            subject: '[Update Lamaran] ' . $this->application->posting->title . ' — ' . $statusLabel
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.job-application-status-updated');
    }
}
