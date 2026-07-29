<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PcPackage;
use App\Models\ProductSku;
use App\Services\PcPackageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PcCustomBuildController extends Controller
{
    public function __construct(private PcPackageService $service) {}

    public function index(Request $request): Response
    {
        $builds = $this->service->getMyBuilds($request->user()->id);

        return Inertia::render('frontend/MyBuilds', [
            'builds' => $this->service->formatForBuilder($builds),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'                    => 'required|string|max:150',
            'builder_category_id'     => 'nullable|string|exists:pc_builder_categories,id',
            // Tidak ada slot wajib — build boleh berisi kombinasi apa pun,
            // asal minimal satu komponen.
            'items'                   => 'required|array|min:1',
            'items.*.component_slot' => 'required|string',
            'items.*.product_sku_id' => 'required|exists:product_skus,id',
            'items.*.quantity'       => 'nullable|integer|min:1|max:99',
        ]);

        $items = collect($data['items'] ?? []);
        $price = ProductSku::whereIn('id', $items->pluck('product_sku_id'))->pluck('price', 'id');
        $total = $items->sum(fn ($i) => (float) ($price[$i['product_sku_id']] ?? 0) * max(1, (int) ($i['quantity'] ?? 1)));

        $this->service->create([
            'user_id'               => $request->user()->id,
            'builder_category_id'   => $data['builder_category_id'] ?? null,
            'name'                  => $data['name'],
            'code'                  => null,
            'type'                  => 'custom',
            'budget_tier'           => $this->service->classifyBudget((float) $total),
            'badge'                 => null,
            'description'           => null,
            'is_active'             => false,
            'enforce_compatibility' => false,
            'order'                 => 0,
            'items'                 => $data['items'] ?? [],
        ]);

        return back()->with('success', 'Build kamu berhasil disimpan.');
    }

    public function destroy(Request $request, PcPackage $pcPackage): RedirectResponse
    {
        abort_if($pcPackage->user_id !== $request->user()->id, 403);

        $this->service->delete($pcPackage);

        return back()->with('success', 'Build berhasil dihapus.');
    }
}
