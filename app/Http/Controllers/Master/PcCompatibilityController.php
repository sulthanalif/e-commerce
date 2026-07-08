<?php

namespace App\Http\Controllers\Master;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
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
        $search  = $request->string('search')->toString();
        $perPage = (int) $request->input('per_page', 10);

        return Inertia::render('master/pc-compatibility/Index', [
            'configuredProducts' => $this->configuredProductsPayload($search, $perPage),
        ]);
    }

    public function create()
    {
        return Inertia::render('master/pc-compatibility/Form', [
            'slots'         => $this->slotsPayload(),
            'slotProducts'  => $this->slotProductsPayload(),
            'configuredIds' => DB::table('product_compatibilities')->pluck('product_id')->unique()->values(),
        ]);
    }

    public function edit(Product $product)
    {
        $product->load(['category', 'brand', 'images' => fn ($q) => $q->orderBy('order')]);

        return Inertia::render('master/pc-compatibility/Form', [
            'slots'         => $this->slotsPayload(),
            'slotProducts'  => $this->slotProductsPayload(),
            'anchor'        => $this->productPayload($product),
            'compatibleIds' => $product->compatibleProducts()->pluck('products.id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'anchor_id'          => ['required', 'string', 'exists:products,id'],
            'compatible_ids'     => ['array'],
            'compatible_ids.*'   => ['string', 'exists:products,id'],
        ]);

        $this->syncPairs($data['anchor_id'], $data['compatible_ids'] ?? []);

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Kompatibilitas produk berhasil disimpan.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'compatible_ids'   => ['array'],
            'compatible_ids.*' => ['string', 'exists:products,id'],
        ]);

        $this->syncPairs($product->id, $data['compatible_ids'] ?? []);

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Kompatibilitas produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        DB::table('product_compatibilities')
            ->where('product_id', $product->id)
            ->orWhere('compatible_product_id', $product->id)
            ->delete();

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Kompatibilitas produk berhasil dihapus.');
    }

    private function syncPairs(string $anchorId, array $ids): void
    {
        $ids = array_values(array_unique(array_diff($ids, [$anchorId])));

        DB::table('product_compatibilities')
            ->where('product_id', $anchorId)
            ->orWhere('compatible_product_id', $anchorId)
            ->delete();

        $now  = now();
        $rows = [];
        foreach ($ids as $id) {
            // Only the anchor's own row is "primary" — the mirror row exists purely so lookups work from either side.
            $rows[] = ['product_id' => $anchorId, 'compatible_product_id' => $id, 'is_primary' => true, 'created_at' => $now, 'updated_at' => $now];
            $rows[] = ['product_id' => $id, 'compatible_product_id' => $anchorId, 'is_primary' => false, 'created_at' => $now, 'updated_at' => $now];
        }
        if (! empty($rows)) {
            DB::table('product_compatibilities')->insert($rows);
        }
    }

    // Only products that were explicitly set up as the anchor (primary side) — not every product
    // pulled in as someone else's compatible pair, otherwise one setup fans out into many rows.
    private function configuredProductsPayload(string $search, int $perPage)
    {
        $anchorIds = DB::table('product_compatibilities')->where('is_primary', true)->distinct()->pluck('product_id');

        return Product::whereIn('id', $anchorIds)
            ->with(['category:id,name', 'brand:id,name', 'images' => fn ($q) => $q->orderBy('order')])
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function ($p) {
                $count = DB::table('product_compatibilities')->where('product_id', $p->id)->where('is_primary', true)->count();
                return array_merge($this->productPayload($p), ['compatible_count' => $count]);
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
