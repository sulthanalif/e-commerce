<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['web', \App\Http\Middleware\ConfigurePusherBroadcast::class]],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['webhooks/midtrans', 'webhooks/shipper', 'analytics/track-product-event']);
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\CheckIpBlacklist::class,
            \App\Http\Middleware\GlobalRateLimit::class,
            \App\Http\Middleware\TrackAffiliateReferral::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->alias([
            // throttle:X,Y = token bucket per user/session, bukan per IP (lihat TokenBucketThrottle).
            'throttle' => \App\Http\Middleware\TokenBucketThrottle::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'login.schedule' => \App\Http\Middleware\EnsureWithinLoginSchedule::class,
            'ip.blacklist' => \App\Http\Middleware\CheckIpBlacklist::class,
            'admin.access' => \App\Http\Middleware\EnsureAdminAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Redirect user tanpa role admin ke home alih-alih 403 mentah
        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            return redirect()->route('home')->with('error', 'Kamu tidak memiliki akses ke halaman tersebut.');
        });

        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('webhooks/*')) {
                return $response;
            }

            $statusCode = $response->getStatusCode();

            // Intercept status error 404, 403, 500, 503 untuk SPA Vue rendering
            // Jangan intercept status 500 jika di local environment agar stack trace debugging tetap dapat diakses
            $isDev500 = app()->environment('local') && $statusCode === 500;
            if (! $isDev500 && in_array($statusCode, [403, 404, 500, 503])) {
                $categories = \App\Models\Category::where('is_active', true)
                    ->whereIn('slug', ['gpu', 'cpu', 'ram', 'storage', 'pre-built'])
                    ->get(['id', 'name', 'slug', 'icon']);

                return \Inertia\Inertia::render('errors/Error', [
                    'status' => $statusCode,
                    'message' => $statusCode === 404
                        ? 'Halaman yang kamu cari mungkin sudah dihapus, dipindahkan, atau link yang kamu tuju salah.'
                        : ($statusCode === 403 ? 'Akses ke halaman ini dibatasi.' : 'Terjadi kesalahan sistem, silakan coba beberapa saat lagi.'),
                    'categories' => $categories,
                ])->toResponse($request)->setStatusCode($statusCode);
            }

            return $response;
        });
    })->create();
