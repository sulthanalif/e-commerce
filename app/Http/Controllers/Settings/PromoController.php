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
use Spatie\Permission\Models\Role;

/**
 * Setelan Promo & Poin: aturan poin belanja. Biaya layanan ada di Settings/PaymentController,
 * setelan ongkir di Settings/ShippingController. Pakai permission setting-payment (sama-sama
 * urusan uang), tidak perlu seed permission baru.
 */
class PromoController extends Controller implements HasMiddleware
{
    private const BOOLEANS = [
        'point_promo_twin_date', 'point_promo_payday', 'point_promo_custom', 'point_reset_enabled', 'point_checkin_enabled',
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
                'point_promo_custom'      => filter_var($raw['point_promo_custom'] ?? '0', FILTER_VALIDATE_BOOLEAN),
                'point_promo_custom_from' => $raw['point_promo_custom_from'] ?? '',
                'point_promo_custom_to'   => $raw['point_promo_custom_to'] ?? '',
                'point_reset_enabled'         => filter_var($raw['point_reset_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
                'point_reset_date'            => $raw['point_reset_date'] ?? now()->addYear()->startOfYear()->toDateString(),
                'point_reset_interval_months' => (int) ($raw['point_reset_interval_months'] ?? 12),
                'point_checkin_enabled'       => filter_var($raw['point_checkin_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
                'point_checkin_day_points'    => app(PointService::class)->checkinDayPoints(),
                'point_roles'                 => app(PointService::class)->roles(),
            ],
            'roles' => Role::orderBy('name')->pluck('name'),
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
            'point_promo_custom'      => ['boolean'],
            'point_promo_custom_from' => ['exclude_unless:point_promo_custom,true', 'required', 'date_format:Y-m-d'],
            'point_promo_custom_to'   => ['exclude_unless:point_promo_custom,true', 'required', 'date_format:Y-m-d', 'after_or_equal:point_promo_custom_from'],
            'point_reset_enabled'         => ['boolean'],
            'point_reset_date'            => ['exclude_unless:point_reset_enabled,true', 'required', 'date', 'after:today'],
            'point_reset_interval_months' => ['sometimes', 'integer', 'in:1,3,6,12,24'],
            'point_checkin_enabled'       => ['boolean'],
            'point_checkin_day_points'    => ['sometimes', 'required', 'array', 'size:' . PointService::CHECKIN_CYCLE],
            'point_checkin_day_points.*'  => ['required', 'integer', 'min:0', 'max:10000'],
            'point_roles'                 => ['sometimes', 'array'],
            'point_roles.*'               => ['string', 'exists:roles,name'],
        ], [
            'date'     => ':attribute harus berupa tanggal.',
            'date_format'    => ':attribute harus berupa tanggal.',
            'after_or_equal' => ':attribute tidak boleh sebelum tanggal mulai.',
            'after'    => ':attribute harus setelah hari ini.',
            'required' => ':attribute wajib diisi.',
            'integer'  => ':attribute harus angka bulat.',
            'min'      => ':attribute minimal :min.',
            'max'      => ':attribute maksimal :max.',
            'in'       => 'Pilihan :attribute tidak valid.',
            'exists'   => 'Pilihan :attribute tidak valid.',
        ], [
            'point_rupiah_per_point'  => 'Belanja per 1 poin',
            'point_base'              => 'Dasar perhitungan poin',
            'point_promo_multiplier'  => 'Pengali poin',
            'point_promo_payday_from' => 'Tanggal mulai gajian',
            'point_promo_custom_from' => 'Tanggal mulai periode',
            'point_promo_custom_to'   => 'Tanggal akhir periode',
            'point_reset_date'            => 'Tanggal reset berikutnya',
            'point_reset_interval_months' => 'Periode reset',
            'point_roles'                 => 'Role penerima poin',
            ...collect(range(0, PointService::CHECKIN_CYCLE - 1))
                ->mapWithKeys(fn ($i) => ["point_checkin_day_points.{$i}" => 'Poin hari ' . ($i + 1)]),
        ]);

        foreach ($validated as $key => $value) {
            StoreSetting::set($key, match (true) {
                in_array($key, self::BOOLEANS, true) => $value ? '1' : '0',
                $key === 'point_roles'               => json_encode(array_values($value)),
                is_array($value)                     => json_encode(array_map('intval', $value)),
                default                              => $value,
            });
        }

        return back()->with('success', 'Setelan promo & poin berhasil disimpan.');
    }
}
