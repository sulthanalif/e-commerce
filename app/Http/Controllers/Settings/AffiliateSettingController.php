<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateSettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-setting'),
        ];
    }

    public function index(): Response
    {
        return Inertia::render('settings/AffiliateSettings', [
            'settings' => [
                'affiliate_enabled'         => (bool) StoreSetting::get('affiliate_enabled', false),
                'affiliate_commission_rate' => (float) StoreSetting::get('affiliate_commission_rate', 5),
                'affiliate_min_withdrawal'  => (int) StoreSetting::get('affiliate_min_withdrawal', 100000),
                'affiliate_cookie_days'     => (int) StoreSetting::get('affiliate_cookie_days', 30),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'affiliate_enabled'         => 'boolean',
            'affiliate_commission_rate' => 'required|numeric|min:0|max:100',
            'affiliate_min_withdrawal'  => 'required|integer|min:0',
            'affiliate_cookie_days'     => 'required|integer|min:1|max:365',
        ]);

        foreach ($data as $key => $value) {
            StoreSetting::set($key, $value);
        }

        return back()->with('success', 'Setelan affiliate berhasil disimpan.');
    }
}
