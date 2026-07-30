<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PcPackage;
use App\Services\PcBuilderSectionService;
use App\Services\PcPackageService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PcPackageController extends Controller implements HasMiddleware
{
    public function __construct(
        private PcPackageService $service,
        private PcBuilderSectionService $sectionService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:pc-package-page', only: ['index']),
            new Middleware('can:pc-package-create', only: ['create', 'store', 'checkCode']),
            new Middleware('can:pc-package-edit', only: ['edit', 'update']),
            new Middleware('can:pc-package-delete', only: ['destroy']),
        ];
    }

    // Frontend: public PC Builder page
    public function builderIndex(Request $request)
    {
        // Tiap tab "rakit sendiri" = satu kategori builder, dan kompatibilitasnya
        // ikut kategori itu. Urut id (ULID) = urut dibuat, jadi PC selalu pertama.
        $builderCategories = \App\Models\PcBuilderCategory::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name']);

        $activeBuilderCategoryId = $request->string('builder_category_id')->toString()
            ?: (string) $builderCategories->first()?->id;

        // Closure, bukan nilai jadi: pindah tab cuma minta `products`, jadi paket
        // dan statistik penjualan tidak ikut dihitung ulang.
        return Inertia::render('frontend/PcBuilder', [
            'packages'   => fn () => $this->service->formatForBuilder($this->service->getAllForBuilder()),
            'section'    => fn () => $this->sectionService->getOrCreate(),
            'products'   => fn () => $this->service->productOptions(null, $activeBuilderCategoryId ?: null),
            'slotDefs'   => fn () => $this->slotDefsFor($activeBuilderCategoryId ?: null),
            'budgetTiers'  => fn () => \App\Models\PcBudgetTier::active()->get(),
            'packageTypes' => fn () => \App\Models\PcPackageType::active()->get(),
            'soldByTier' => fn () => $this->service->soldByBudgetTier(),

            'builderCategories'       => $builderCategories,
            'activeBuilderCategoryId' => $activeBuilderCategoryId,
        ]);
    }

    public function index(Request $request)
    {
        $search  = $request->query('search', '');
        $perPage = (int) $request->query('per_page', 10);

        return Inertia::render('master/pc-packages/Index', [
            'packages'     => $this->service->getAll($search, $perPage),
            // Label kolom Tipe & Budget ikut master, bukan peta hardcode di Vue.
            'budgetTiers'  => \App\Models\PcBudgetTier::orderBy('sort_order')->get(['key', 'title']),
            'packageTypes' => \App\Models\PcPackageType::orderBy('sort_order')->get(['key', 'title']),
        ]);
    }

    public function create(Request $request)
    {
        // Kompatibilitas berbeda per kategori builder, jadi daftar komponen
        // dimuat ulang (partial reload) tiap kategori di form diganti.
        $builderCategoryId = $request->string('builder_category_id')->toString() ?: null;

        return Inertia::render('master/pc-packages/Form', [
            'products'          => $this->service->productOptions(null, $builderCategoryId),
            'slotDefs'          => $this->slotDefsFor($builderCategoryId),
            'builderCategories' => $this->builderCategoryOptions(),
            'budgetTiers'       => \App\Models\PcBudgetTier::active()->get(),
            'packageTypes'      => \App\Models\PcPackageType::active()->get(),
        ]);
    }

    /** Slot komponen yang berlaku untuk sebuah kategori builder (null = slot lama). */
    private function slotDefsFor(?string $builderCategoryId): array
    {
        return $builderCategoryId
            ? (\App\Models\PcBuilderCategory::find($builderCategoryId)?->slotDefs()
                ?? \App\Models\PcBuilderCategory::legacySlotDefs())
            : \App\Models\PcBuilderCategory::legacySlotDefs();
    }

    private function builderCategoryOptions(): array
    {
        return \App\Models\PcBuilderCategory::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->toArray();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'builder_category_id'           => ['required', 'string', 'exists:pc_builder_categories,id'],
            'name'                          => 'required|string|max:150',
            'code'                          => ['required', 'string', 'min:5', 'max:15', 'regex:/^[A-Z0-9]+$/', Rule::unique('pc_packages', 'code')],
            'type'                          => ['required', \Illuminate\Validation\Rule::in(\App\Models\PcPackageType::active()->pluck('key'))],
            'budget_tier'                   => ['required', \Illuminate\Validation\Rule::in(\App\Models\PcBudgetTier::active()->pluck('key'))],
            'badge'                         => 'nullable|string|max:50',
            'description'                   => 'nullable|string',
            'is_active'                     => 'required|boolean',
            'enforce_compatibility'         => 'required|boolean',
            'order'                         => 'required|integer|min:0',
            'items'                         => 'required|array|min:1',
            'items.*.component_slot'        => 'required|string',
            'items.*.product_sku_id'        => 'required|exists:product_skus,id',
            'items.*.quantity'              => 'nullable|integer|min:1|max:99',
        ]);

        $this->service->create($data);
        ActivityLog::record('product', 'create', "Membuat paket PC: {$data['name']}", PcPackage::class, null, $data['name']);

        return redirect()->route('master.pc-packages.index')
            ->with('success', 'Paket PC berhasil ditambahkan.');
    }

    public function edit(Request $request, PcPackage $pcPackage)
    {
        $package = $this->service->findById($pcPackage->id);

        $items = $package->items->map(fn ($i) => [
            'component_slot' => $i->component_slot,
            'product_sku_id' => $i->product_sku_id,
            'quantity'       => max(1, (int) $i->quantity),
        ])->toArray();

        $builderCategoryId = $request->string('builder_category_id')->toString()
            ?: $package->builder_category_id;

        return Inertia::render('master/pc-packages/Form', [
            'package'           => array_merge($package->toArray(), ['items' => $items]),
            'products'          => $this->service->productOptions(null, $builderCategoryId),
            'slotDefs'          => $this->slotDefsFor($builderCategoryId),
            'builderCategories' => $this->builderCategoryOptions(),
            'budgetTiers'       => \App\Models\PcBudgetTier::active()->get(),
            'packageTypes'      => \App\Models\PcPackageType::active()->get(),
        ]);
    }

    public function update(Request $request, PcPackage $pcPackage)
    {
        $data = $request->validate([
            'builder_category_id'           => ['required', 'string', 'exists:pc_builder_categories,id'],
            'name'                          => 'required|string|max:150',
            'code'                          => ['required', 'string', 'min:5', 'max:15', 'regex:/^[A-Z0-9]+$/', Rule::unique('pc_packages', 'code')->ignore($pcPackage->id)],
            'type'                          => ['required', \Illuminate\Validation\Rule::in(\App\Models\PcPackageType::active()->pluck('key'))],
            'budget_tier'                   => ['required', \Illuminate\Validation\Rule::in(\App\Models\PcBudgetTier::active()->pluck('key'))],
            'badge'                         => 'nullable|string|max:50',
            'description'                   => 'nullable|string',
            'is_active'                     => 'required|boolean',
            'enforce_compatibility'         => 'required|boolean',
            'order'                         => 'required|integer|min:0',
            'items'                         => 'required|array|min:1',
            'items.*.component_slot'        => 'required|string',
            'items.*.product_sku_id'        => 'required|exists:product_skus,id',
            'items.*.quantity'              => 'nullable|integer|min:1|max:99',
        ]);

        $this->service->update($pcPackage, $data);
        ActivityLog::record('product', 'update', "Mengubah paket PC: {$data['name']}", PcPackage::class, $pcPackage->id, $data['name']);

        return redirect()->route('master.pc-packages.index')
            ->with('success', 'Paket PC berhasil diperbarui.');
    }

    public function destroy(PcPackage $pcPackage)
    {
        $name = $pcPackage->name;
        $id   = $pcPackage->id;
        $this->service->delete($pcPackage);
        ActivityLog::record('product', 'delete', "Menghapus paket PC: {$name}", PcPackage::class, $id, $name);

        return redirect()->route('master.pc-packages.index')
            ->with('success', 'Paket PC berhasil dihapus.');
    }

    public function checkCode(Request $request)
    {
        $code    = strtoupper($request->string('code')->trim()->toString());
        $exclude = $request->string('exclude')->toString();

        $available = $code !== '' && ! PcPackage::where('code', $code)
            ->when($exclude, fn ($q) => $q->where('id', '!=', $exclude))
            ->exists();

        return response()->json(['available' => $available]);
    }

}
