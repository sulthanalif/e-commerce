<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /** Akun baru per IP per jam. */
    private const MAX_PER_HOUR = 5;

    /** Manusia butuh beberapa detik untuk mengisi nama, email dan dua password. */
    private const MIN_FILL_MS = 3000;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $this->rejectBots($input);

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        $user->assignRole('user');

        RateLimiter::hit($this->limiterKey(), 3600);

        return $user;
    }

    /**
     * Field dari BotGuard.vue: `_hp` (honeypot, harus kosong), `_elapsed` (ms sejak form dibuka),
     * `cf_turnstile` (token Cloudflare, hanya dicek kalau TURNSTILE_SECRET_KEY diisi).
     */
    private function rejectBots(array $input): void
    {
        $fail = fn (string $msg) => throw ValidationException::withMessages(['captcha' => $msg]);

        if (RateLimiter::tooManyAttempts($this->limiterKey(), self::MAX_PER_HOUR)) {
            $fail('Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam satu jam.');
        }

        // Pesan sama untuk honeypot dan timer supaya bot tidak tahu jebakan mana yang kena.
        if (filled($input['_hp'] ?? null) || (int) ($input['_elapsed'] ?? 0) < self::MIN_FILL_MS) {
            $fail('Pendaftaran gagal. Muat ulang halaman lalu coba lagi.');
        }

        $secret = config('services.turnstile.secret_key');
        if (! $secret) {
            return;
        }

        $token = (string) ($input['cf_turnstile'] ?? '');
        if ($token === '') {
            $fail('Selesaikan verifikasi anti-bot dulu.');
        }

        try {
            $ok = Http::asForm()->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => request()->ip(),
                ])
                ->json('success') === true;
        } catch (\Throwable $e) {
            // Cloudflare tidak terjangkau: tolak (fail closed), tapi catat supaya ketahuan kalau sering.
            Log::warning('Turnstile siteverify gagal: ' . $e->getMessage());
            $ok = false;
        }

        if (! $ok) {
            $fail('Verifikasi anti-bot gagal. Coba lagi.');
        }
    }

    private function limiterKey(): string
    {
        return 'register:' . request()->ip();
    }
}
