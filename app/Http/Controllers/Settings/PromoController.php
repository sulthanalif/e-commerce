<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\PointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Setelan Promo & Poin: aturan poin belanja. Biaya layanan ada di Settings/PaymentController,
 * setelan ongkir di Settings/ShippingController. Pakai permission setting-payment (sama-sama
 * urusan uang), tidak perlu seed permission baru.
 */
class PromoController extends Controller implements HasMiddleware
{
    private const BOOLEANS = [
        'point_promo_twin_date', 'point_promo_payday',
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('can:setting-payment'),
        ];
    }

    public function index(): Response
    {
        $raw  = StoreSetting::allAsArray();
        $bool = fn (string $key) => filter_var($raw[$key] ?? '1', FILTER_VALIDATE_BOOLEAN);

        return Inertia::render('settings/Promo', [
            'settings' => [
                'point_rupiah_per_point'  => (int) ($raw['point_rupiah_per_point'] ?? PointService::DEFAULT_RUPIAH_PER_POINT),
                'point_base'              => $raw['point_base'] ?? 'subtotal',
                'point_promo_multiplier'  => (int) ($raw['point_promo_multiplier'] ?? PointService::DEFAULT_PROMO_MULTIPLIER),
                'point_promo_twin_date'   => $bool('point_promo_twin_date'),
                'point_promo_payday'      => $bool('point_promo_payday'),
                'point_promo_payday_from' => (int) ($raw['point_promo_payday_from'] ?? PointService::DEFAULT_PAYDAY_FROM),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'point_rupiah_per_point'  => ['required', 'integer', 'min:1'],
            'point_base'              => ['required', 'in:subtotal,grand_total'],
            'point_promo_multiplier'  => ['required', 'integer', 'min:1', 'max:100'],
            'point_promo_twin_date'   => ['boolean'],
            'point_promo_payday'      => ['boolean'],
            'point_promo_payday_from' => ['required', 'integer', 'min:1', 'max:31'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer'  => ':attribute harus angka bulat.',
            'min'      => ':attribute minimal :min.',
            'max'      => ':attribute maksimal :max.',
            'in'       => 'Pilihan :attribute tidak valid.',
        ], [
            'point_rupiah_per_point'  => 'Belanja per 1 poin',
            'point_base'              => 'Dasar perhitungan poin',
            'point_promo_multiplier'  => 'Pengali poin',
            'point_promo_payday_from' => 'Tanggal mulai gajian',
        ]);

        foreach ($validated as $key => $value) {
            StoreSetting::set($key, in_array($key, self::BOOLEANS, true) ? ($value ? '1' : '0') : $value);
        }

        return back()->with('success', 'Setelan promo & poin berhasil disimpan.');
    }
}
