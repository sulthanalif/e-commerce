<?php

namespace App\Http\Requests\Concerns;

use App\Services\TurnstileService;
use Illuminate\Validation\Validator;

/** Pemeriksaan anti-bot untuk form yang memakai BotGuard.vue. */
trait RejectsBots
{
    public function after(TurnstileService $turnstile): array
    {
        return [function (Validator $validator) use ($turnstile) {
            // Token Turnstile sekali pakai, jadi jangan dihabiskan untuk isian yang sudah pasti ditolak.
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // Pesan sama untuk honeypot dan timer supaya bot tidak tahu jebakan mana yang kena.
            if (filled($this->input('_hp')) || (int) $this->input('_elapsed') < 3000) {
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
}
