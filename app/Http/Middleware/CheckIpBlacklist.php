<?php

namespace App\Http\Middleware;

use App\Models\IpBlacklist;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckIpBlacklist
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();

        if (IpBlacklist::isBlocked($ip)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak. IP Anda telah diblokir.'], 403);
            }

            abort(403, 'Akses ditolak. IP Anda telah diblokir oleh administrator.');
        }

        return $next($request);
    }
}
