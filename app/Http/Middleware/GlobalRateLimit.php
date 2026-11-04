<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batas dasar untuk SEMUA route web, termasuk yang tidak punya `throttle` sendiri.
 *
 * - Per user (login) atau per session (tamu): jauh di atas pemakaian manusia, termasuk polling chat.
 * - Tamu juga per IP, lebih longgar: menangkap bot yang membuang cookie atau mengarang session ID
 *   (tiap request jadi session baru). User yang login tidak dihitung per IP, jadi kantor dengan
 *   satu IP NAT hanya berbagi kuota untuk pengunjung yang belum login.
 */
class GlobalRateLimit
{
    public const PER_IDENTITY = 300; // request/menit per user atau session
    public const PER_GUEST_IP = 600; // request/menit per IP, khusus tamu

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            TokenBucketThrottle::take('global:ip:'.$request->ip(), self::PER_GUEST_IP, 60 / self::PER_GUEST_IP);
        }

        TokenBucketThrottle::take('global:'.TokenBucketThrottle::identity($request), self::PER_IDENTITY, 60 / self::PER_IDENTITY);

        return $next($request);
    }
}
