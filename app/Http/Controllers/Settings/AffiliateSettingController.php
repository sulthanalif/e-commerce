<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AffiliateSkuRate;
use App\Models\ProductSku;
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
                'affiliate_cookie_days'             => (int) StoreSetting::get('affiliate_cookie_days', 30),
                'affiliate_cookie_reset_after_order' => (bool) StoreSetting::get('affiliate_cookie_reset_after_order', true),
            ],
            'skuRates' => AffiliateSkuRate::orderBy('sku_code')->get(['sku_code', 'commission_rate']),
            'skuOptions' => ProductSku::with('product:id,name')
                ->orderBy('sku_code')
                ->get(['id', 'sku_code', 'product_id'])
                ->map(fn($s) => ['value' => $s->sku_code, 'label' => $s->sku_code . ' — ' . ($s->product->name ?? '-')]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'affiliate_enabled'         => 'boolean',
            'affiliate_commission_rate' => 'required|numeric|min:0|max:100',
            'affiliate_min_withdrawal'  => 'required|integer|min:0',
            'affiliate_cookie_days'             => 'required|integer|min:1|max:365',
            'affiliate_cookie_reset_after_order' => 'boolean',
        ]);

        foreach ($data as $key => $value) {
            StoreSetting::set($key, $value);
        }

        return back()->with('success', 'Setelan affiliate berhasil disimpan.');
    }

    public function bulkStoreSku(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rates'                   => 'required|array|min:1',
            'rates.*.sku_code'        => 'required|string|max:100|exists:product_skus,sku_code',
            'rates.*.commission_rate' => 'required|numeric|min:0|max:100',
        ]);

        foreach ($data['rates'] as $rate) {
            AffiliateSkuRate::updateOrCreate(
                ['sku_code' => $rate['sku_code']],
                ['commission_rate' => $rate['commission_rate']]
            );
        }

        return back()->with('success', count($data['rates']) . ' rate SKU berhasil disimpan.');
    }

    public function storeSku(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku_code'        => 'required|string|max:100|exists:product_skus,sku_code',
            'commission_rate' => 'required|numeric|min:0|max:100',
        ]);

        AffiliateSkuRate::updateOrCreate(
            ['sku_code' => $data['sku_code']],
            ['commission_rate' => $data['commission_rate']]
        );

        return back()->with('success', "Rate SKU {$data['sku_code']} berhasil disimpan.");
    }

    public function destroySku(string $skuCode): RedirectResponse
    {
        AffiliateSkuRate::where('sku_code', $skuCode)->delete();

        return back()->with('success', "Rate SKU {$skuCode} berhasil dihapus.");
    }
}
