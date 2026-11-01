<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'body'     => ['required', 'string', 'max:2000'],
            'ref'      => ['nullable', 'array'],
            'ref.type' => ['required_with:ref', 'in:product,order'],
            'ref.id'   => ['required_with:ref', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Pesan tidak boleh kosong.',
            'body.max'      => 'Pesan maksimal 2000 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => trim((string) $this->input('body'))]);
    }
}
