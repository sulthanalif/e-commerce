<?php

namespace App\Http\Middleware;

use App\Events\ChatMessageSent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Muat kredensial Pusher dari store_settings khusus untuk /broadcasting/auth
 * lalu daftarkan ulang routes/channels.php ke driver Pusher yang baru dibuat.
 */
class ConfigurePusherBroadcast
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! ChatMessageSent::applyPusherConfig()) {
            abort(403, 'Realtime broadcasting tidak aktif.');
        }

        require base_path('routes/channels.php');

        return $next($request);
    }
}
