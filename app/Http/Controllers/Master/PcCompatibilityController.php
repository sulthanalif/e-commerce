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
        $filterCategoryId   = $request->string('category_id')->toString() ?: null;

        return Inertia::render('master/pc-compatibility/Index', [
            'configuredProducts' => $this->configuredProductsPayload($search, $perPage, $filterBuilderCatId, $filterCategoryId),
            'builderCategories'  => $this->builderCategoryOptions(),
            'categories'         => \App\Models\Category::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters'            => [
                'builder_category_id' => $filterBuilderCatId,
                'category_id'         => $filterCategoryId,
            ],
        ]);
    }

    public function create(Request $request)
    {
        // Slot ikut kategori builder yang dipilih di form; form memuat ulang
        // keduanya lewat partial reload tiap kategorinya diganti.
        $builderCategoryId = $request->string('builder_category_id')->toString() ?: null;

        return Inertia::render('master/pc-compatibility/Form', [
            'slotDefs'          => $this->slotDefsPayload($builderCategoryId),
            'slotProducts'      => $this->slotProductsPayload($builderCategoryId),
            'builderCategories' => $this->builderCategoryOptions(),
            'builderCategoryId' => $builderCategoryId,
        ]);
    }

    public function edit(Request $request, Product $product)
    {
        $builderCategoryId = $request->string('builder_category_id')->toString();
        abort_if($builderCategoryId === '', 404);

        $product->load(['category', 'brand', 'images' => fn ($q) => $q->orderBy('order')]);

        return Inertia::render('master/pc-compatibility/Form', [
            'slotDefs'          => $this->slotDefsPayload($builderCategoryId),
            'slotProducts'      => $this->slotProductsPayload($builderCategoryId),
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
            // Boleh lebih dari satu produk utama: daftar pasangan yang sama
            // dipasang ke semuanya sekaligus, jadi admin tidak perlu mengulang
            // form yang identik untuk tiap produk.
            'anchor_ids'          => ['required', 'array', 'min:1'],
            'anchor_ids.*'        => ['string', 'exists:products,id'],
            'compatible_ids'      => ['array'],
            'compatible_ids.*'    => ['string', 'exists:products,id'],
        ]);

        $this->syncPairs(
            $data['builder_category_id'],
            $data['anchor_ids'],
            $data['compatible_ids'] ?? []
        );

        $jumlah = count($data['anchor_ids']);

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', $jumlah > 1
                ? "Kompatibilitas untuk {$jumlah} produk utama berhasil disimpan."
                : 'Kompatibilitas produk berhasil disimpan.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'builder_category_id' => ['required', 'string', 'exists:pc_builder_categories,id'],
            'compatible_ids'      => ['array'],
            'compatible_ids.*'    => ['string', 'exists:products,id'],
        ]);

        $this->syncPairs($data['builder_category_id'], [$product->id], $data['compatible_ids'] ?? []);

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
     * Aturan selalu diganti utuh untuk tiap (kategori builder × anchor).
     * Kategori builder lain tidak ikut tersentuh.
     *
     * Menerima banyak anchor sekaligus, dan penghapusannya dilakukan untuk
     * SEMUA anchor dulu baru insert. Kalau dikerjakan satu per satu, anchor
     * berikutnya akan menghapus pasangan yang baru saja dibuat anchor
     * sebelumnya — kejadian ketika satu anchor ikut terdaftar di daftar
     * pasangan anchor yang lain.
     *
     * @param string[] $anchorIds
     */
    private function syncPairs(string $builderCategoryId, array $anchorIds, array $ids): void
    {
        $anchorIds = array_values(array_unique(array_filter($anchorIds)));
        if (! $anchorIds) {
            return;
        }

        DB::transaction(function () use ($builderCategoryId, $anchorIds, $ids) {
            DB::table('product_compatibilities')
                ->where('builder_category_id', $builderCategoryId)
                ->where(fn ($q) => $q
                    ->whereIn('product_id', $anchorIds)
                    ->orWhereIn('compatible_product_id', $anchorIds))
                ->delete();

            $now  = now();
            $rows = [];

            foreach ($anchorIds as $anchorId) {
                // Produk tidak dipasangkan dengan dirinya sendiri.
                $pasangan = array_values(array_unique(array_diff($ids, [$anchorId])));

                foreach ($pasangan as $id) {
                    // Hanya baris milik anchor yang primary — baris cerminnya ada
                    // supaya pencarian tetap jalan dari sisi mana pun.
                    $rows[] = ['builder_category_id' => $builderCategoryId, 'product_id' => $anchorId, 'compatible_product_id' => $id, 'is_primary' => true, 'created_at' => $now, 'updated_at' => $now];
                    $rows[] = ['builder_category_id' => $builderCategoryId, 'product_id' => $id, 'compatible_product_id' => $anchorId, 'is_primary' => false, 'created_at' => $now, 'updated_at' => $now];
                }
            }

            // Dua anchor yang saling mencantumkan bisa menghasilkan baris kembar;
            // disaring supaya tidak menabrak unique index.
            $unik = [];
            foreach ($rows as $r) {
                $unik[$r['product_id'] . '|' . $r['compatible_product_id']] ??= $r;
            }

            if ($unik) {
                DB::table('product_compatibilities')->insert(array_values($unik));
            }
        });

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
    private function configuredProductsPayload(string $search, int $perPage, ?string $builderCategoryId, ?string $categoryId = null)
    {
        $anchors = DB::table('product_compatibilities as pc')
            ->join('products as p', 'p.id', '=', 'pc.product_id')
            ->where('pc.is_primary', true)
            ->when($builderCategoryId, fn ($q) => $q->where('pc.builder_category_id', $builderCategoryId))
            ->when($categoryId, fn ($q) => $q->where('p.category_id', $categoryId))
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

    /**
     * Slot komponen milik kategori builder. Label & ikon tampilannya diurus frontend
     * lewat kamus `SLOTS` di usePcSlots.ts — sengaja tidak diduplikasi di sini,
     * karena daftar slot yang dobel di banyak file sudah pernah bikin bug.
     */
    private function slotDefsPayload(?string $builderCategoryId): array
    {
        return $builderCategoryId
            ? (PcBuilderCategory::find($builderCategoryId)?->slotDefs()
                ?? PcBuilderCategory::legacySlotDefs())
            : PcBuilderCategory::legacySlotDefs();
    }

    // Semua produk di kategori slot milik kategori builder ini, dimuat sekaligus
    // (sama seperti form paket).
    private function slotProductsPayload(?string $builderCategoryId): array
    {
        $categoryNames = collect($this->slotDefsPayload($builderCategoryId))
            ->flatMap(fn (array $def) => $def['categories'])
            ->unique()
            ->values()
            ->toArray();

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
