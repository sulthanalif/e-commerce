<?php

namespace App\Http\Controllers;

use App\Http\Requests\Discount\StoreDiscountRequest;
use App\Http\Requests\Discount\UpdateDiscountRequest;
use App\Models\Product;
use App\Services\DiscountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DiscountController extends Controller
{
    public function __construct(
        private DiscountService $service
    ) {}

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
            'products' => $this->getProductOptions(),
        ]);
    }

    public function store(StoreDiscountRequest $request)
    {
        try {
            $id = $this->service->store($request->toDto());
            return redirect()->route('discounts.edit', $id)
                             ->with('success', 'Diskon berhasil dibuat.');
        } catch (\Throwable $e) {
            Log::error('Discount store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat membuat diskon.');
        }
    }

    public function edit(int $id)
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
                'items'       => $discount->items->map(fn ($item) => [
                    'product_id'   => $item->product_id,
                    'product_name' => $item->product->name,
                    'product_image'=> $item->product->images->first()
                                        ? '/storage/' . $item->product->images->first()->image_path
                                        : '/images/default.jpg',
                    'min_price'    => (float) $item->product->skus->min('price'),
                    'type'         => $item->type,
                    'value'        => (float) $item->value,
                ])->toArray(),
            ],
            'products' => $this->getProductOptions(),
        ]);
    }

    public function update(UpdateDiscountRequest $request, int $id)
    {
        try {
            $this->service->update($id, $request->toDto());
            return redirect()->back()->with('success', 'Diskon berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Discount update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui diskon.');
        }
    }

    public function destroy(int $id)
    {
        try {
            $this->service->delete($id);
            return redirect()->route('discounts.index')
                             ->with('success', 'Diskon berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Discount delete error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus diskon.');
        }
    }

    private function getProductOptions(): array
    {
        return Product::with(['images', 'skus'])
            ->where('is_active', true)
            ->get()
            ->map(fn ($p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'image' => $p->images->first()
                    ? '/storage/' . $p->images->first()->image_path
                    : '/images/default.jpg',
                'min_price' => (float) $p->skus->min('price'),
            ])
            ->toArray();
    }
}
