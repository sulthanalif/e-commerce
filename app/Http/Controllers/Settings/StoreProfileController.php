<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Appearance;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class StoreProfileController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:setting-store'),
        ];
    }

    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();
        $appearance = Appearance::latest()->first();

        $settings = [
            'store_name'      => $raw['store_name'] ?? '',
            'store_address'   => $raw['store_address'] ?? '',
            'store_phone'     => $raw['store_phone'] ?? '',
            'store_email'     => $raw['store_email'] ?? '',
            'whatsapp_number' => $raw['whatsapp_number'] ?? '',
            'app_name'        => $appearance?->name_app ?? config('app.name'),
            'app_icon'        => $appearance?->icon_app ? \Illuminate\Support\Facades\Storage::url($appearance->icon_app) : null,
            'app_logo'        => $appearance?->logo_app ? \Illuminate\Support\Facades\Storage::url($appearance->logo_app) : null,
        ];

        return Inertia::render('settings/StoreProfile', [
            'settings'   => $settings,
            'updated_at' => $appearance?->updated_at?->translatedFormat('d F Y, H:i'),
            'edited_by'  => $appearance?->user?->name,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'store_name'      => ['required', 'string', 'max:100'],
            'store_phone'     => ['nullable', 'string', 'max:20'],
            'store_email'     => ['nullable', 'email', 'max:100'],
            'store_address'   => ['nullable', 'string', 'max:500'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'app_name'        => ['nullable', 'string', 'max:255'],
            'app_icon'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,ico', 'max:2048'],
            'app_logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        // 1. Save Store Settings
        $storeKeys = ['store_name', 'store_phone', 'store_email', 'store_address', 'whatsapp_number'];
        foreach ($storeKeys as $key) {
            StoreSetting::set($key, $request->input($key) ?? '');
        }

        // 2. Save Appearance
        $lastAppearance = Appearance::latest()->first();
        $iconPath = $lastAppearance?->icon_app;
        $logoPath = $lastAppearance?->logo_app;

        if ($request->hasFile('app_icon')) {
            $iconPath = $request->file('app_icon')->store('icons', 'public');
        }

        if ($request->hasFile('app_logo')) {
            $logoPath = $request->file('app_logo')->store('logos', 'public');
        }

        Appearance::updateOrCreate(
            ['id' => $lastAppearance?->id],
            [
                'edited_by' => auth()->id(),
                'name_app'  => $request->input('app_name'),
                'icon_app'  => $iconPath,
                'logo_app'  => $logoPath,
            ]
        );

        return back()->with('success', 'Profil dan tampilan toko berhasil diperbarui.');
    }
}
