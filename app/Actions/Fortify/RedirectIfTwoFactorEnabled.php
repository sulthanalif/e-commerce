<?php

namespace App\Actions\Fortify;

use App\Models\StoreSetting;
use Inertia\Inertia;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

/**
 * Challenge 2FA bawaan Fortify, tapi bisa dimatikan global oleh super admin
 * (StoreSetting `two_factor_enabled`, menu Autentikasi).
 */
class RedirectIfTwoFactorEnabled extends RedirectIfTwoFactorAuthenticatable
{
    public function handle($request, $next)
    {
        if (! filter_var(StoreSetting::get('two_factor_enabled', '0'), FILTER_VALIDATE_BOOLEAN)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    protected function twoFactorChallengeResponse($request, $user)
    {
        $response = parent::twoFactorChallengeResponse($request, $user);

        // Hard redirect: login dari drawer frontend, CSS Bootstrap harus dibuang dulu
        // sebelum halaman challenge (layout admin) dirender. Sama alasan dengan LoginResponse.
        return $request->wantsJson() ? $response : Inertia::location(route('two-factor.login'));
    }
}
