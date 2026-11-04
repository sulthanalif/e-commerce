<?php

namespace App\Actions\Fortify;

use Closure;
use App\Support\TokenBucket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Kunci login setelah gagal berulang, tanpa memblokir seluruh situs.
 *
 * - Per email + IP (fixed window): satu orang yang lupa password hanya mengunci akunnya sendiri
 *   dari IP itu, rekan sekantor (IP NAT yang sama) tetap bisa login dengan email masing-masing.
 * - Per IP (token bucket): cadangan IP_BUCKET_SIZE kegagalan yang terisi lagi 1 token tiap
 *   IP_REFILL_SECONDS. Salah ketik wajar sekantor seharian tidak menumpuk jadi kunci, dan kalau
 *   habis tunggunya cuma sampai 1 token terisi. Penebak terus-menerus tertahan di laju isi ulang.
 *   Yang dikunci hanya form login, halaman toko tetap bisa dibuka.
 *
 * Hanya login yang gagal yang dihitung (lihat LogAuthActivity::handleFailed).
 */
class EnsureLoginNotLocked
{
    public const ACCOUNT_MAX = 10;
    public const ACCOUNT_MINUTES = 15;
    public const IP_BUCKET_SIZE = 50;
    public const IP_REFILL_SECONDS = 60;

    public function handle(Request $request, Closure $next)
    {
        $accountKey = self::accountKey((string) $request->input('email'), $request->ip());

        $seconds = max(
            RateLimiter::tooManyAttempts($accountKey, self::ACCOUNT_MAX) ? RateLimiter::availableIn($accountKey) : 0,
            TokenBucket::wait(self::ipKey($request->ip()), self::IP_BUCKET_SIZE, self::IP_REFILL_SECONDS),
        );

        if ($seconds > 0) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan login yang gagal. Coba lagi dalam '.max(1, (int) ceil($seconds / 60)).' menit, atau pakai "Lupa password".',
            ]);
        }

        return $next($request);
    }

    public static function recordFailure(string $email, string $ip): void
    {
        RateLimiter::hit(self::accountKey($email, $ip), self::ACCOUNT_MINUTES * 60);
        TokenBucket::take(self::ipKey($ip), self::IP_BUCKET_SIZE, self::IP_REFILL_SECONDS, force: true);
    }

    public static function clearAccount(string $email, string $ip): void
    {
        RateLimiter::clear(self::accountKey($email, $ip));
    }

    private static function ipKey(string $ip): string
    {
        return 'login-lock:ip-bucket:'.$ip;
    }

    private static function accountKey(string $email, string $ip): string
    {
        return 'login-lock:account:'.Str::transliterate(Str::lower($email)).'|'.$ip;
    }
}
