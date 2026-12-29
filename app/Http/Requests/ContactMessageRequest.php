<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RejectsBots;
use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    use RejectsBots;

    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:100'],
            'phone'   => ['required', 'string', 'regex:/^[0-9+() -]{8,20}$/'],
            'email'   => ['required', 'email', 'max:100'],
            'topic'   => ['nullable', 'string', 'max:60'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'    => 'Nama wajib diisi.',
            'name.max'         => 'Nama maksimal 100 karakter.',
            'phone.required'   => 'Nomor WhatsApp wajib diisi.',
            'phone.regex'      => 'Nomor WhatsApp harus 8 sampai 20 digit.',
            'email.required'   => 'Email wajib diisi.',
            'email.email'      => 'Format email belum benar.',
            'subject.max'      => 'Subjek maksimal 150 karakter.',
            'message.required' => 'Pesan wajib diisi.',
            'message.max'      => 'Pesan maksimal 3000 karakter.',
            'consent.accepted' => 'Centang persetujuan supaya kami boleh menghubungimu.',
        ];
    }
}
