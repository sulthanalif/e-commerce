<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\RedirectIfTwoFactorEnabled;
use App\Actions\Fortify\RejectLoginOutsideSchedule;
use App\Actions\Fortify\ResetUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, function () {
            return new class implements LoginResponse, TwoFactorLoginResponse {
                public function toResponse($request)
                {
                    $user = auth()->user();
                    $home = match (true) {
                        $user?->hasRole('user')      => route('home'),
                        $user?->hasRole('affiliate') => route('affiliate-dashboard.index'),
                        $user?->hasRole('sales')     => route('sales-dashboard.index'),
                        default                      => config('fortify.home', '/dashboard'),
                    };

                    if ($request->wantsJson()) {
                        return response()->json(['two_factor' => false]);
                    }

                    // Force a hard redirect so the blade <head> re-renders without
                    // frontend Bootstrap CSS that may have been loaded on a prior page.
                    session()->flash('success', 'Selamat datang, ' . $user?->name . '!');

                    return Inertia::location(session()->pull('url.intended', $home));
                }
            };
        });

        // Login lewat challenge 2FA pakai redirect per role yang sama, bukan fortify.home.
        $this->app->singleton(TwoFactorLoginResponse::class, fn ($app) => $app->make(LoginResponse::class));

        // Kode 2FA salah: kembali ke asal (drawer login frontend atau halaman challenge),
        // bukan selalu ke two-factor.login seperti bawaan Fortify.
        $this->app->singleton(FailedTwoFactorLoginResponse::class, function () {
            return new class implements FailedTwoFactorLoginResponse {
                public function toResponse($request)
                {
                    [$key, $message] = $request->filled('recovery_code')
                        ? ['recovery_code', 'Kode pemulihan tidak valid.']
                        : ['code', 'Kode autentikasi tidak valid.'];

                    if ($request->wantsJson()) {
                        throw \Illuminate\Validation\ValidationException::withMessages([$key => [$message]]);
                    }

                    return back()->withErrors([$key => $message]);
                }
            };
        });

        $this->app->singleton(LogoutResponse::class, function () {
            return new class implements LogoutResponse {
                public function toResponse($request)
                {
                    // Hard redirect so admin CSS is flushed when returning to frontend.
                    session()->flash('success', 'Berhasil keluar dari akun.');

                    return Inertia::location('/');
                }
            };
        });

        $this->app->singleton(VerifyEmailResponse::class, function () {
            return new class implements VerifyEmailResponse {
                public function toResponse($request)
                {
                    $user = auth()->user();
                    $home = match (true) {
                        $user?->hasRole('user')      => route('home'),
                        $user?->hasRole('affiliate') => route('affiliate-dashboard.index'),
                        default                      => config('fortify.home', '/dashboard'),
                    };

                    return Inertia::location($home);
                }
            };
        });

        $this->app->singleton(RegisterResponse::class, function () {
            return new class implements RegisterResponse {
                public function toResponse($request)
                {
                    $user = auth()->user();

                    if ($request->wantsJson()) {
                        return response()->json(['two_factor' => false]);
                    }

                    if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail()) {
                        return redirect()->route('verification.notice');
                    }

                    return redirect()->route('home')->with('success', 'Akun berhasil dibuat! Selamat datang, ' . $user?->name . '!');
                }
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureLoginPipeline();
    }

    /**
     * Pipeline login default Fortify, plus cek jadwal jam kerja.
     *
     * Langkahnya diletakkan setelah AttemptToAuthenticate: password sudah terbukti benar
     * dulu, jadi pesan "di luar jam kerja" tidak bocor ke penebak email. Sisanya dijaga
     * sama dengan bawaan Fortify (lihat AuthenticatedSessionController::loginPipeline).
     */
    private function configureLoginPipeline(): void
    {
        Fortify::authenticateThrough(fn () => array_filter([
            \App\Actions\Fortify\EnsureLoginNotLocked::class,
            config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectIfTwoFactorEnabled::class : null,
            AttemptToAuthenticate::class,
            RejectLoginOutsideSchedule::class,
            PrepareAuthenticatedSession::class,
        ]));
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        // Login via frontend drawer only — direct GET /login redirects to home.
        Fortify::loginView(fn (Request $request) => redirect('/'));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register'));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
