<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Http\Requests\Discount\StoreDiscountRequest;
use App\Http\Requests\Discount\UpdateDiscountRequest;
use App\Models\ActivityLog;
use App\Models\ProductSku;
use App\Services\DiscountService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DiscountController extends Controller implements HasMiddleware
{
    public function __construct(
        private DiscountService $service
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:discount-page', only: ['index']),
            new Middleware('can:discount-create', only: ['create', 'store']),
            new Middleware('can:discount-edit', only: ['edit', 'update']),
            new Middleware('can:discount-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        return Inertia::render('discounts/Index', [
            'discounts' => $this->service->getAll($request),
            'filters'   => $request->only(['search', 'per_page']),
        ]);
    }

    public function create()
    {
        return Inertia::render('discounts/Form', [
            'skus' => $this->getSkuOptions(),
        ]);
    }

    public function store(StoreDiscountRequest $request)
    {
        try {
            $id = $this->service->store($request->toDto());
            ActivityLog::record('discount', 'create', "Membuat diskon: {$request->title}", null, $id, $request->title);
            return redirect()->route('discounts.index')
                             ->with('success', 'Diskon berhasil dibuat.');
        } catch (\Throwable $e) {
            Log::error('Discount store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat membuat diskon.');
        }
    }

    public function edit(string $id)
    {
        $discount = $this->service->findById($id);

        return Inertia::render('discounts/Form', [
            'discount' => [
                'id'          => $discount->id,
                'title'       => $discount->title,
                'description' => $discount->description,
                'start_date'  => $discount->start_date->toDateString(),
                'end_date'    => $discount->end_date->toDateString(),
                'is_active'   => $discount->is_active,
                'is_priority' => $discount->is_priority,
                'items'       => $discount->items->map(fn ($item) => [
                    'product_sku_id' => $item->product_sku_id,
                    'product_name'   => $item->productSku?->product?->name ?? 'Produk',
                    'product_code'   => $item->productSku?->product?->product_code,
                    'sku_code'       => $item->productSku?->sku_code,
                    'category_name'  => $item->productSku?->product?->category?->name,
                    'brand_name'     => $item->productSku?->product?->brand?->name,
                    'variant'        => $item->productSku?->attributeValues ? $item->productSku->attributeValues->pluck('value')->join(' / ') : '',
                    'product_image'  => ($di = ImageHandler::firstImagePath($item->productSku?->product?->images ?? collect())) ? '/storage/'.$di : '/images/default.jpg',
                    'price'          => (float) ($item->productSku?->price ?? 0),
                    'type'           => $item->type,
                    'value'          => (float) $item->value,
                    'max_qty'        => $item->max_qty,
                ])->toArray(),
            ],
            'skus' => $this->getSkuOptions(),
        ]);
    }

    public function update(UpdateDiscountRequest $request, string $id)
    {
        try {
            $this->service->update($id, $request->toDto());
            ActivityLog::record('discount', 'update', "Mengubah diskon: {$request->title}", null, $id, $request->title);
            return redirect()->route('discounts.index')
                             ->with('success', 'Diskon berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Discount update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui diskon.');
        }
    }

    public function destroy(string $id)
    {
        try {
            $this->service->delete($id);
            ActivityLog::record('discount', 'delete', "Menghapus diskon ID: {$id}", null, $id);
            return redirect()->route('discounts.index')
                             ->with('success', 'Diskon berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Discount delete error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus diskon.');
        }
    }

    private function getSkuOptions(): array
    {
        return ProductSku::select(['id', 'product_id', 'sku_code', 'price'])
            ->with([
                'product:id,name,product_code,category_id,brand_id',
                'product.images:id,product_id,image_path',
                'product.category:id,name',
                'product.brand:id,name',
                'attributeValues:id,product_sku_id,value',
            ])
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->get()
            ->map(fn ($sku) => [
                'id'            => $sku->id,
                'product_name'  => $sku->product?->name ?? 'Produk',
                'product_code'  => $sku->product?->product_code,
                'sku_code'      => $sku->sku_code,
                'variant'       => $sku->attributeValues ? $sku->attributeValues->pluck('value')->join(' / ') : '',
                'category_name' => $sku->product?->category?->name,
                'brand_name'    => $sku->product?->brand?->name,
                'image'         => ($di = ImageHandler::firstImagePath($sku->product?->images ?? collect())) ? '/storage/'.$di : '/images/default.jpg',
                'price'         => (float) $sku->price,
            ])
            ->toArray();
    }
}
