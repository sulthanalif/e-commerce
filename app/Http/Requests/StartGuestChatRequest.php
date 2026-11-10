<?php

namespace App\Http\Requests;

use App\Services\TurnstileService;
use Illuminate\Validation\Validator;

/** Pesan pertama tamu. Field anti-bot datang dari BotGuard.vue, sama seperti form register. */
class StartGuestChatRequest extends SendGuestChatMessageRequest
{
    private const MIN_FILL_MS = 3000;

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

    public function after(TurnstileService $turnstile): array
    {
        return [function (Validator $validator) use ($turnstile) {
            // Token Turnstile sekali pakai, jadi jangan dihabiskan untuk isian yang sudah pasti ditolak.
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // Pesan sama untuk honeypot dan timer supaya bot tidak tahu jebakan mana yang kena.
            if (filled($this->input('_hp')) || (int) $this->input('_elapsed') < self::MIN_FILL_MS) {
                $validator->errors()->add('captcha', 'Terlalu cepat. Tunggu beberapa detik lalu kirim lagi.');

                return;
            }

            if (! $turnstile->enabled()) {
                return;
            }

            $token = (string) $this->input('cf_turnstile');
            if ($token === '') {
                $validator->errors()->add('captcha', 'Selesaikan verifikasi anti-bot dulu.');
            } elseif (! $turnstile->verify($token)) {
                $validator->errors()->add('captcha', 'Verifikasi anti-bot gagal. Coba lagi.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name')))]);
    }
}
