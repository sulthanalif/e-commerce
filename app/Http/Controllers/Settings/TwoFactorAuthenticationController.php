<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use App\Models\StoreSetting;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class TwoFactorAuthenticationController extends Controller
{

    /**
     * Show the user's two-factor authentication settings page.
     */
    public function show(TwoFactorAuthenticationRequest $request): Response
    {
        abort_unless(filter_var(StoreSetting::get('two_factor_enabled', '0'), FILTER_VALIDATE_BOOLEAN), 404);

        $request->ensureStateIsValid();

        // Customer pakai halaman frontend, admin/staf pakai layout dashboard.
        $page = $request->user()->hasRole('user') ? 'frontend/TwoFactor' : 'settings/TwoFactor';

        return Inertia::render($page, [
            'twoFactorEnabled' => $request->user()->hasEnabledTwoFactorAuthentication(),
            'requiresConfirmation' => Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm'),
            // Konfirmasi password lewat modal di halaman (bukan redirect password.confirm).
            // Endpoint enable/disable/QR Fortify tetap dijaga password.confirm di sisi server.
            'passwordConfirmed' => ! Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword')
                || time() - $request->session()->get('auth.password_confirmed_at', 0) < config('auth.password_timeout', 10800),
        ]);
    }
}
