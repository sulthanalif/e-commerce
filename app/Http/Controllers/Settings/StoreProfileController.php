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
            'whatsapp_widget_title' => $raw['whatsapp_widget_title'] ?? 'Ada yang bisa kami bantu?',
            'whatsapp_widget_subtitle' => $raw['whatsapp_widget_subtitle'] ?? 'Pilih customer support atau divisi yang ingin Anda hubungi:',
            'whatsapp_contacts' => (function () use ($raw) {
                $decoded = json_decode($raw['whatsapp_contacts'] ?? '[]', true);
                if (is_array($decoded) && !empty($decoded)) {
                    return $decoded;
                }
                $defaultNum = ($raw['whatsapp_number'] ?? null) ?: config('whatsapp.number');
                return [
                    [
                        'id' => 'wa-1',
                        'name' => 'Customer Care & Layanan Garansi',
                        'number' => $defaultNum,
                        'role_desc' => 'Bantuan klaim, retur barang, dan status pesanan',
                        'hours' => 'Senin – Sabtu: 09.00 – 18.00 WIB',
                        'is_active' => true,
                    ],
                    [
                        'id' => 'wa-2',
                        'name' => 'Konsultasi Rakit PC & Gaming',
                        'number' => '081280097479',
                        'role_desc' => 'Rekomendasi spesifikasi & simulasi budget rakit',
                        'hours' => 'Setiap Hari: 09.00 – 21.00 WIB',
                        'is_active' => true,
                    ],
                ];
            })(),
            'gtm_container_id' => $raw['gtm_container_id'] ?? '',
            'checkout_enabled' => filter_var($raw['checkout_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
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
            'store_name'               => ['required', 'string', 'max:100'],
            'store_phone'              => ['nullable', 'string', 'max:20'],
            'store_email'              => ['nullable', 'email', 'max:100'],
            'store_address'            => ['nullable', 'string', 'max:500'],
            'whatsapp_number'          => ['nullable', 'string', 'max:20'],
            'whatsapp_widget_title'    => ['nullable', 'string', 'max:100'],
            'whatsapp_widget_subtitle' => ['nullable', 'string', 'max:200'],
            'whatsapp_contacts'        => ['nullable', 'array'],
            'whatsapp_contacts.*.id'   => ['nullable', 'string', 'max:50'],
            'whatsapp_contacts.*.name' => ['required', 'string', 'max:100'],
            'whatsapp_contacts.*.number' => ['required', 'string', 'max:30'],
            'whatsapp_contacts.*.role_desc' => ['nullable', 'string', 'max:200'],
            'whatsapp_contacts.*.hours' => ['nullable', 'string', 'max:100'],
            'whatsapp_contacts.*.is_active' => ['nullable', 'boolean'],
            'checkout_enabled'         => ['nullable', 'boolean'],
            'gtm_container_id'         => ['nullable', 'string', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
            'app_name'                 => ['nullable', 'string', 'max:255'],
            'app_icon'                 => ['nullable', 'image', 'mimes:jpg,jpeg,png,ico', 'max:2048'],
            'app_logo'                 => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ] + array_fill_keys(
            array_map(fn ($k) => $k, $waKeys),
            ['nullable', 'string', 'max:1000'],
        ), [
            'gtm_container_id.regex' => 'ID GTM harus berformat GTM-XXXXXXX, huruf besar dan angka. ID GA4 (G-...) diisi di dalam GTM.',
        ]);

        // 1. Save Store Settings
        $storeKeys = array_merge(
            ['store_name', 'store_phone', 'store_email', 'store_address', 'whatsapp_number', 'whatsapp_widget_title', 'whatsapp_widget_subtitle'],
            $waKeys,
        );
        foreach ($storeKeys as $key) {
            StoreSetting::set($key, $request->input($key) ?? '');
        }

        $contacts = $request->input('whatsapp_contacts', []);
        if (is_array($contacts)) {
            $cleanContacts = [];
            foreach ($contacts as $index => $c) {
                $name = trim($c['name'] ?? '');
                $number = trim($c['number'] ?? '');
                if (!$name || !$number) {
                    continue;
                }
                $cleanContacts[] = [
                    'id'        => $c['id'] ?? ('wa-' . ($index + 1)),
                    'name'      => $name,
                    'number'    => $number,
                    'role_desc' => trim($c['role_desc'] ?? ''),
                    'hours'     => trim($c['hours'] ?? ''),
                    'is_active' => filter_var($c['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                ];
            }
            StoreSetting::set('whatsapp_contacts', json_encode($cleanContacts, JSON_UNESCAPED_UNICODE));
        }

        // Form lama yang tidak mengirim kolom ini tidak boleh mematikan pelacakan.
        if ($request->exists('gtm_container_id')) {
            StoreSetting::set('gtm_container_id', $request->input('gtm_container_id') ?? '');
        }

        StoreSetting::set('checkout_enabled', $request->boolean('checkout_enabled') ? '1' : '0');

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
