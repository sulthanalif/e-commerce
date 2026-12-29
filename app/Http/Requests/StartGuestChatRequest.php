<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RejectsBots;

/** Pesan pertama tamu. Field anti-bot datang dari BotGuard.vue, sama seperti form register. */
class StartGuestChatRequest extends SendGuestChatMessageRequest
{
    use RejectsBots;

    public function rules(): array
    {
        return parent::rules() + [
            'name' => ['required', 'string', 'min:2', 'max:50', "regex:/^\p{L}[\p{L} .'-]*$/u", 'not_regex:' . self::LINK_PATTERN],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'name.required'  => 'Nama wajib diisi.',
            'name.min'       => 'Nama minimal 2 huruf.',
            'name.max'       => 'Nama maksimal 50 karakter.',
            'name.regex'     => 'Nama hanya boleh berisi huruf.',
            'name.not_regex' => 'Nama hanya boleh berisi huruf.',
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name')))]);
    }
}
