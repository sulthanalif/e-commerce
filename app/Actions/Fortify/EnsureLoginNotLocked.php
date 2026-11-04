<?php

namespace App\Actions\Fortify;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Kunci login setelah gagal berulang, tanpa memblokir seluruh situs.
 *
 * - Per email + IP: satu orang yang lupa password hanya mengunci akunnya sendiri dari IP itu,
 *   rekan sekantor (IP NAT yang sama) tetap bisa login dengan email masing-masing.
 * - Per IP: batas tinggi untuk penebak banyak email sekaligus. Yang dikunci hanya form login,
 *   halaman toko tetap bisa dibuka.
 *
 * Hanya login yang gagal yang dihitung (lihat LogAuthActivity::handleFailed).
 */
class EnsureLoginNotLocked
{
    public const ACCOUNT_MAX = 10;
    public const ACCOUNT_MINUTES = 15;
    public const IP_MAX = 50;
    public const IP_MINUTES = 30;

    public function handle(Request $request, Closure $next)
    {
        [$accountKey, $ipKey] = self::keys((string) $request->input('email'), $request->ip());

        $seconds = max(
            RateLimiter::tooManyAttempts($accountKey, self::ACCOUNT_MAX) ? RateLimiter::availableIn($accountKey) : 0,
            RateLimiter::tooManyAttempts($ipKey, self::IP_MAX) ? RateLimiter::availableIn($ipKey) : 0,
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
        [$accountKey, $ipKey] = self::keys($email, $ip);
        RateLimiter::hit($accountKey, self::ACCOUNT_MINUTES * 60);
        RateLimiter::hit($ipKey, self::IP_MINUTES * 60);
    }

    public static function clearAccount(string $email, string $ip): void
    {
        RateLimiter::clear(self::keys($email, $ip)[0]);
    }

    private static function keys(string $email, string $ip): array
    {
        return [
            'login-lock:account:'.Str::transliterate(Str::lower($email)).'|'.$ip,
            'login-lock:ip:'.$ip,
        ];
    }
}
