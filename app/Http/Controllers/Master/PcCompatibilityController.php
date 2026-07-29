<?php

namespace App\Http\Controllers\Master;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Models\PcBuilderCategory;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PcCompatibilityController extends Controller implements HasMiddleware
{
    // Same slots as the PC Package builder, so compatibility is set the same way a package is built.
    private const SLOTS = [
        'cpu'     => ['label' => 'Processor (CPU)',      'icon' => '🧠', 'category' => 'CPU'],
        'mobo'    => ['label' => 'Motherboard',          'icon' => '📋', 'category' => 'MOTHERBOARD'],
        'ram'     => ['label' => 'RAM',                  'icon' => '💾', 'category' => 'RAM'],
        'ssd'     => ['label' => 'Storage (SSD/HDD)',    'icon' => '💿', 'category' => 'STORAGE'],
        'gpu'     => ['label' => 'Graphics Card (GPU)',  'icon' => '🖥️', 'category' => 'GPU'],
        'psu'     => ['label' => 'Power Supply (PSU)',   'icon' => '⚡', 'category' => 'PSU & UPS'],
        'case'    => ['label' => 'PC Case',              'icon' => '📦', 'category' => 'PC CASE'],
        'cooling' => ['label' => 'CPU Cooler',           'icon' => '❄️', 'category' => 'KIPAS & HEATSINK'],
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('can:pc-compatibility-page', only: ['index']),
            new Middleware('can:pc-compatibility-create', only: ['create', 'store']),
            new Middleware('can:pc-compatibility-edit', only: ['edit', 'update']),
            new Middleware('can:pc-compatibility-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search             = $request->string('search')->toString();
        $perPage            = (int) $request->input('per_page', 10);
        $filterBuilderCatId = $request->string('builder_category_id')->toString() ?: null;

        return Inertia::render('master/pc-compatibility/Index', [
            'configuredProducts' => $this->configuredProductsPayload($search, $perPage, $filterBuilderCatId),
            'builderCategories'  => $this->builderCategoryOptions(),
            'filters'            => ['builder_category_id' => $filterBuilderCatId],
        ]);
    }

    public function create()
    {
        return Inertia::render('master/pc-compatibility/Form', [
            'slots'             => $this->slotsPayload(),
            'slotProducts'      => $this->slotProductsPayload(),
            'builderCategories' => $this->builderCategoryOptions(),
        ]);
    }

    public function edit(Request $request, Product $product)
    {
        $builderCategoryId = $request->string('builder_category_id')->toString();
        abort_if($builderCategoryId === '', 404);

        $product->load(['category', 'brand', 'images' => fn ($q) => $q->orderBy('order')]);

        return Inertia::render('master/pc-compatibility/Form', [
            'slots'             => $this->slotsPayload(),
            'slotProducts'      => $this->slotProductsPayload(),
            'builderCategories' => $this->builderCategoryOptions(),
            'anchor'            => $this->productPayload($product),
            'builderCategoryId' => $builderCategoryId,
            'compatibleIds'     => DB::table('product_compatibilities')
                ->where('builder_category_id', $builderCategoryId)
                ->where('product_id', $product->id)
                ->where('is_primary', true)
                ->pluck('compatible_product_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'builder_category_id' => ['required', 'string', 'exists:pc_builder_categories,id'],
            'anchor_id'           => ['required', 'string', 'exists:products,id'],
            'compatible_ids'      => ['array'],
            'compatible_ids.*'    => ['string', 'exists:products,id'],
        ]);

        $this->syncPairs($data['builder_category_id'], $data['anchor_id'], $data['compatible_ids'] ?? []);

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Kompatibilitas produk berhasil disimpan.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'builder_category_id' => ['required', 'string', 'exists:pc_builder_categories,id'],
            'compatible_ids'      => ['array'],
            'compatible_ids.*'    => ['string', 'exists:products,id'],
        ]);

        $this->syncPairs($data['builder_category_id'], $product->id, $data['compatible_ids'] ?? []);

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Kompatibilitas produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product)
    {
        $data = $request->validate([
            'builder_category_id' => ['required', 'string', 'exists:pc_builder_categories,id'],
        ]);

        DB::table('product_compatibilities')
            ->where('builder_category_id', $data['builder_category_id'])
            ->where(fn ($q) => $q
                ->where('product_id', $product->id)
                ->orWhere('compatible_product_id', $product->id))
            ->delete();

        \App\Services\PcPackageService::flushProductOptionsCache();

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Kompatibilitas produk berhasil dihapus.');
    }

    /**
     * Aturan selalu diganti utuh untuk satu (kategori builder × anchor).
     * Kategori builder lain tidak ikut tersentuh.
     */
    private function syncPairs(string $builderCategoryId, string $anchorId, array $ids): void
    {
        $ids = array_values(array_unique(array_diff($ids, [$anchorId])));

        DB::table('product_compatibilities')
            ->where('builder_category_id', $builderCategoryId)
            ->where(fn ($q) => $q
                ->where('product_id', $anchorId)
                ->orWhere('compatible_product_id', $anchorId))
            ->delete();

        $now  = now();
        $rows = [];
        foreach ($ids as $id) {
            // Only the anchor's own row is "primary" — the mirror row exists purely so lookups work from either side.
            $rows[] = ['builder_category_id' => $builderCategoryId, 'product_id' => $anchorId, 'compatible_product_id' => $id, 'is_primary' => true, 'created_at' => $now, 'updated_at' => $now];
            $rows[] = ['builder_category_id' => $builderCategoryId, 'product_id' => $id, 'compatible_product_id' => $anchorId, 'is_primary' => false, 'created_at' => $now, 'updated_at' => $now];
        }
        if (! empty($rows)) {
            DB::table('product_compatibilities')->insert($rows);
        }

        \App\Services\PcPackageService::flushProductOptionsCache();
    }

    private function builderCategoryOptions(): array
    {
        return PcBuilderCategory::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->toArray();
    }

    /**
     * Satu baris = satu pasangan (kategori builder × produk anchor). Hanya produk
     * yang memang di-set sebagai anchor (sisi primary) — bukan setiap produk yang
     * kebetulan ikut terseret sebagai pasangan orang lain.
     */
    private function configuredProductsPayload(string $search, int $perPage, ?string $builderCategoryId)
    {
        $anchors = DB::table('product_compatibilities as pc')
            ->join('products as p', 'p.id', '=', 'pc.product_id')
            ->where('pc.is_primary', true)
            ->when($builderCategoryId, fn ($q) => $q->where('pc.builder_category_id', $builderCategoryId))
            ->when($search, fn ($q) => $q->where('p.name', 'like', "%{$search}%"))
            ->groupBy('pc.builder_category_id', 'pc.product_id', 'p.name')
            ->orderBy('p.name')
            ->select('pc.builder_category_id', 'pc.product_id', DB::raw('COUNT(*) as compatible_count'))
            ->paginate($perPage)
            ->withQueryString();

        $products   = Product::whereIn('id', collect($anchors->items())->pluck('product_id'))
            ->with(['category:id,name', 'brand:id,name', 'images' => fn ($q) => $q->orderBy('order')])
            ->get()->keyBy('id');
        $categories = PcBuilderCategory::whereIn('id', collect($anchors->items())->pluck('builder_category_id'))
            ->pluck('name', 'id');

        return $anchors->through(function ($row) use ($products, $categories) {
            $product = $products->get($row->product_id);

            return array_merge($this->productPayload($product), [
                'builder_category_id'   => $row->builder_category_id,
                'builder_category_name' => $categories->get($row->builder_category_id) ?? '—',
                'compatible_count'      => (int) $row->compatible_count,
            ]);
        });
    }

    private function slotsPayload(): array
    {
        return collect(self::SLOTS)
            ->map(fn ($slot, $key) => ['key' => $key, ...$slot])
            ->values()
            ->toArray();
    }

    // All products belonging to any of the PC-builder slot categories, loaded upfront (same as the package builder form).
    private function slotProductsPayload(): array
    {
        $categoryNames = collect(self::SLOTS)->pluck('category')->values()->toArray();

        return Product::where('is_active', true)
            ->whereHas('category', fn ($q) => $q->whereIn('name', $categoryNames))
            ->with(['category:id,name', 'brand:id,name', 'images' => fn ($q) => $q->orderBy('order')])
            ->orderBy('name')
            ->get(['id', 'name', 'product_code', 'category_id', 'brand_id'])
            ->map(fn ($p) => $this->productPayload($p))
            ->values()
            ->toArray();
    }

    private function productPayload(Product $product): array
    {
        return [
            'id'            => $product->id,
            'name'          => $product->name,
            'product_code'  => $product->product_code,
            'category_name' => $product->category?->name ?? '-',
            'brand_name'    => $product->brand?->name ?? '-',
            'image'         => ImageHandler::firstImagePath($product->images) ?: null,
        ];
    }
}
