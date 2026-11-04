<?php

namespace App\Http\Middleware;

use App\Support\TokenBucket;
use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengganti alias `throttle`: `throttle:X,Y` jadi token bucket berisi X token yang penuh lagi
 * dalam Y menit, dihitung per route per user (login) atau per session (tamu), bukan per IP.
 * Jadi satu kantor di balik satu IP NAT tidak berbagi kuota.
 *
 * `throttle:X,Y,ip` menghitung per IP, untuk pengirim tanpa cookie seperti webhook.
 * Limiter bernama (mis. `throttle:login` dari Fortify) tetap diteruskan ke ThrottleRequests bawaan.
 * Bot yang membuang cookie (session baru tiap request) ditangkap GlobalRateLimit per IP.
 */
class TokenBucketThrottle extends ThrottleRequests
{
    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1, $by = ''): Response
    {
        if (! is_numeric($maxAttempts)) {
            // Tepat 3 argumen: ThrottleRequests hanya mengenali named limiter kalau func_num_args() === 3.
            return parent::handle($request, $next, $maxAttempts);
        }

        $capacity = (int) $maxAttempts;
        $refillSeconds = $decayMinutes * 60 / $capacity;
        $route = $request->route();
        $key = 'bucket:'.($route?->getName() ?? $route?->uri() ?? $request->path()).'|'.($by === 'ip' ? 'ip:'.$request->ip() : self::identity($request));

        self::take($key, $capacity, $refillSeconds);

        return $next($request);
    }

    /** Ambil 1 token atau lempar 429 dengan Retry-After. */
    public static function take(string $key, int $capacity, float $refillSeconds): void
    {
        $wait = TokenBucket::take($key, $capacity, $refillSeconds);
        if ($wait > 0) {
            throw new ThrottleRequestsException('Too Many Attempts.', null, [
                'Retry-After' => (int) ceil($wait),
                'X-RateLimit-Limit' => $capacity,
                'X-RateLimit-Remaining' => 0,
            ]);
        }
    }

    public static function identity(Request $request): string
    {
        return $request->user()
            ? 'user:'.$request->user()->getAuthIdentifier()
            : 'session:'.$request->session()->getId();
    }
}
