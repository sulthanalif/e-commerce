<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthenticationSettingRequest;
use App\Models\ActivityLog;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticationSettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('access/Authentication', [
            'twoFactorEnabled' => filter_var(StoreSetting::get('two_factor_enabled', '0'), FILTER_VALIDATE_BOOLEAN),
            'usersWithTwoFactor' => User::whereNotNull('two_factor_confirmed_at')->count(),
        ]);
    }

    public function update(AuthenticationSettingRequest $request): RedirectResponse
    {
        $enabled = $request->boolean('two_factor_enabled');
        StoreSetting::set('two_factor_enabled', $enabled ? '1' : '0');

        ActivityLog::record('autentikasi', 'update', '2FA global ' . ($enabled ? 'diaktifkan' : 'dinonaktifkan'));

        return back()->with('success', 'Setelan autentikasi berhasil disimpan.');
    }
}
