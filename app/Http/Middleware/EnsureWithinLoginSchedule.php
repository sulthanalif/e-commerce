<?php

namespace App\Http\Middleware;

use App\Services\LoginScheduleService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Menendang sesi yang masih terbuka setelah jam kerjanya lewat.
 *
 * Pipeline login sudah menolak di form; ini yang mengurus sesi yang sudah jalan,
 * termasuk user 2FA yang tidak lewat pipeline itu.
 */
class EnsureWithinLoginSchedule
{
    public function __construct(private LoginScheduleService $schedule) {}

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $this->schedule->blocks($user)) {
            $message = $this->schedule->denialMessage();

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }

            return redirect()->route('home')->with('error', $message);
        }

        return $next($request);
    }
}
