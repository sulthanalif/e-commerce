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

        $waFields = config('whatsapp.fields');

        $settings = [
            'store_name'      => $raw['store_name'] ?? '',
            'store_address'   => $raw['store_address'] ?? '',
            'store_phone'      => $raw['store_phone'] ?? '',
            'store_email'      => $raw['store_email'] ?? '',
            'whatsapp_number'  => ($raw['whatsapp_number'] ?? null) ?: config('whatsapp.number'),
            'checkout_enabled' => filter_var($raw['checkout_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'chat_enabled'     => filter_var($raw['chat_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'chat_guest_enabled' => filter_var($raw['chat_guest_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'app_name'         => $appearance?->name_app ?? config('app.name'),
            'app_icon'        => $appearance?->icon_app ? \Illuminate\Support\Facades\Storage::url($appearance->icon_app) : null,
            'app_logo'        => $appearance?->logo_app ? \Illuminate\Support\Facades\Storage::url($appearance->logo_app) : null,
        ];

        foreach ($waFields as $key => $field) {
            // Sama seperti di HandleInertiaRequests: kosong berarti pakai default,
            // jadi form menampilkan kalimat yang benar-benar dipakai frontend.
            $settings[$key] = trim((string) ($raw[$key] ?? '')) ?: $field['default'];
        }

        return Inertia::render('settings/StoreProfile', [
            'settings'   => $settings,
            // Form WhatsApp dirender dari daftar ini, jadi menambah konteks baru
            // cukup di config/whatsapp.php.
            'waFields'   => collect($waFields)->map(fn ($f, $k) => [
                'key'   => $k,
                'label' => $f['label'],
                'hint'  => $f['hint'],
                'rows'  => $f['rows'],
                'vars'  => $f['vars'],
            ])->values(),
            'updated_at' => $appearance?->updated_at?->translatedFormat('d F Y, H:i'),
            'edited_by'  => $appearance?->user?->name,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $waKeys = array_keys(config('whatsapp.fields'));

        $request->validate([
            'store_name'      => ['required', 'string', 'max:100'],
            'store_phone'     => ['nullable', 'string', 'max:20'],
            'store_email'     => ['nullable', 'email', 'max:100'],
            'store_address'   => ['nullable', 'string', 'max:500'],
            'whatsapp_number'  => ['nullable', 'string', 'max:20'],
            'checkout_enabled' => ['nullable', 'boolean'],
            'chat_enabled'     => ['nullable', 'boolean'],
            'chat_guest_enabled' => ['nullable', 'boolean'],
            'app_name'         => ['nullable', 'string', 'max:255'],
            'app_icon'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,ico', 'max:2048'],
            'app_logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ] + array_fill_keys(
            array_map(fn ($k) => $k, $waKeys),
            ['nullable', 'string', 'max:1000'],
        ));

        // 1. Save Store Settings
        $storeKeys = array_merge(
            ['store_name', 'store_phone', 'store_email', 'store_address', 'whatsapp_number'],
            $waKeys,
        );
        foreach ($storeKeys as $key) {
            StoreSetting::set($key, $request->input($key) ?? '');
        }

        StoreSetting::set('checkout_enabled', $request->boolean('checkout_enabled') ? '1' : '0');
        StoreSetting::set('chat_enabled', $request->boolean('chat_enabled') ? '1' : '0');
        StoreSetting::set('chat_guest_enabled', $request->boolean('chat_guest_enabled') ? '1' : '0');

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
