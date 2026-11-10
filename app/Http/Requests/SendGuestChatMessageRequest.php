<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendGuestChatMessageRequest extends FormRequest
{
    /** Link adalah muatan utama spam: URL lengkap, www., dan domain telanjang seperti bit.ly atau wa.me. */
    protected const LINK_PATTERN = '/https?:\/\/|www\.|\b[a-z0-9-]+\.(com|id|net|org|co|xyz|info|site|online|shop|store|link|ly|me|io|biz|top|click)\b/iu';

    public function rules(): array
    {
        return [
            'body'     => ['required', 'string', 'max:1000', 'not_regex:' . self::LINK_PATTERN],
            'ref'      => ['nullable', 'array'],
            'ref.type' => ['required_with:ref', 'in:product,order'],
            'ref.id'   => ['required_with:ref', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required'  => 'Pesan tidak boleh kosong.',
            'body.max'       => 'Pesan maksimal 1000 karakter.',
            'body.not_regex' => 'Tamu tidak bisa mengirim link. Tulis nama produknya saja.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => trim((string) $this->input('body'))]);
    }
}
