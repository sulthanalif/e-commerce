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

class CareerSettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:career-setting-page', only: ['index']),
            new Middleware('can:career-setting-edit', only: ['update']),
        ];
    }

    public function index(): Response
    {
        return Inertia::render('settings/CareerSetting', [
            'settings' => [
                'career_hrd_email' => StoreSetting::get('career_hrd_email', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'career_hrd_email' => 'nullable|email|max:255',
        ]);

        StoreSetting::set('career_hrd_email', $request->input('career_hrd_email', ''));

        return back()->with('success', 'Setelan karir berhasil disimpan.');
    }
}
