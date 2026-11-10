<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Verifikasi token Cloudflare Turnstile di server. Dipakai form register dan chat tamu. */
class TurnstileService
{
    public function enabled(): bool
    {
        return filled(config('services.turnstile.secret_key'));
    }

    public function verify(string $token): bool
    {
        try {
            return Http::asForm()->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => request()->ip(),
                ])
                ->json('success') === true;
        } catch (\Throwable $e) {
            // Cloudflare tidak terjangkau: tolak (fail closed), tapi catat supaya ketahuan kalau sering.
            Log::warning('Turnstile siteverify gagal: ' . $e->getMessage());

            return false;
        }
    }
}
