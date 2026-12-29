<?php

namespace App\Services;

use App\Mail\ContactMessageMail;
use App\Models\StoreSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactMessageService
{
    public function recipient(): ?string
    {
        return StoreSetting::get('contact_form_email') ?: (StoreSetting::get('store_email') ?: null);
    }

    /** @return bool false kalau pesan tidak bisa diteruskan ke siapa pun. */
    public function send(array $data): bool
    {
        $recipient = $this->recipient();
        if (! $recipient) {
            Log::error('Form kontak: email penerima belum diatur, pesan ditolak.');

            return false;
        }

        try {
            Mail::to($recipient)->queue(new ContactMessageMail(
                Arr::only($data, ['name', 'phone', 'email', 'topic', 'subject', 'message']),
            ));
        } catch (\Throwable $e) {
            Log::error('Form kontak gagal dikirim: ' . $e->getMessage());

            return false;
        }

        return true;
    }
}
