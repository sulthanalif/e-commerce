<?php

namespace App\Repositories;

use App\Dto\Product\StoreProductDto;
use App\Helpers\ImageHandler;
use App\Interfaces\ProductRepositoryInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSku;
use App\Traits\GeneratesSkuCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductRepository implements ProductRepositoryInterface
{
    use GeneratesSkuCode;

    public function __construct(
        private Product $model,
        private ProductAttribute $attributeModel
    ){}

    public function getProducts(?string $search, int $perPage)
    {
        $query = $this->model->query()
            ->with(['category', 'skus', 'brand', 'images' => fn ($q) => $q->orderBy('order')])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%")
                    ->orWhere('online_code', 'like', "%{$search}%")
                    ->orWhereHas('brand', function ($brand) use ($search) {
                        $brand->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('category', function ($cat) use ($search) {
                        $cat->where('name', 'like', "%{$search}%");
                    });
                });
            });

        return $query->latest()
            ->paginate($perPage)
            ->through(fn ($product) => [
                'id'           => $product->id,
                'product_code' => $product->product_code,
                'online_code'  => $product->online_code,
                'name'         => $product->name,
                'slug'         => $product->slug,
                'category'     => $product->category->name ?? 'Uncategorized',
                'image'        => ImageHandler::firstImagePath($product->images) ?: null,
                'min_price'    => $product->skus->min('price'),
                'max_price'    => $product->skus->max('price'),
                'total_stock'  => $product->skus->sum('stock'),
                'total_variant' => $product->skus->count(),
                'brand'        => $product->brand->name ?? 'No Brand',
                'is_active'    => $product->is_active,
            ]);
    }

    public function findById(string $id)
    {
        return $this->model
            ->with(['category', 'skus.attributeValues.attribute', 'skus.image', 'brand',
                    'images' => fn ($q) => $q->orderBy('order')])
            ->findOrFail($id);
    }

    public function findByIdForEdit(string $id)
    {
        $product = $this->findById($id);

        $attributes = $product->skus->flatMap->attributeValues
            ->groupBy('attribute.name')
            ->map(function ($values, $name) {
                return [
                    'name'   => $name,
                    'values' => $values->pluck('value')->unique()->values()->toArray(),
                ];
            })->values()->toArray();

        $productData = $product->toArray();
        $productData['attributes'] = $attributes;

        return $productData;
    }

    public function storeProduct(StoreProductDto $dto, string $slug, array $uploadedImages)
    {
        $brand    = $dto->brand_id ? Brand::find($dto->brand_id) : null;
        $category = Category::find($dto->category_id);

        // Generate one base code per product — shared by all SKUs, also used as online_code
        $baseCode = $this->generateProductBaseCode($brand?->name, $category?->name ?? '');

        $performanceData = $this->handleBase64PerformanceImages($dto->performance_data);

        $product = $this->model->create([
            'category_id'       => $dto->category_id,
            'product_code'      => $dto->product_code,
            'online_code'       => $baseCode,
            'name'              => $dto->name,
            'slug'              => $slug,
            'brand_id'          => $dto->brand_id,
            'description'       => $dto->description,
            'specifications'    => $dto->specifications,
            'short_description' => $dto->short_description,
            'warranty'          => $dto->warranty,
            'tags'              => $dto->tags,
            'performance_data'  => $performanceData,
            'is_active'         => $dto->is_active,
        ]);

        foreach ($uploadedImages as $order => $path) {
            $product->images()->create(['image_path' => $path, 'order' => $order]);
        }

        // Map image_index → actual DB ID (images saved in submission order)
        $imageIds = $product->images->pluck('id')->values()->toArray();

        $attributeMap = [];
        foreach ($dto->attributes ?? [] as $attr) {
            $attribute = $this->attributeModel->firstOrCreate(['name' => $attr['name']]);
            $attributeMap[$attr['name']] = $attribute->id;
        }

        foreach ($dto->skus as $skuData) {
            $variantValues = array_values($skuData['variant_values'] ?? []);
            $skuCode = $this->generateUniqueSkuCode(
                $dto->name,
                $brand?->name,
                $category?->name ?? '',
                $variantValues,
                $baseCode,
            );

            $imageId = $skuData['image_id'] ?? null ?: null;
            if (! $imageId && isset($skuData['image_index'])) {
                $imageId = $imageIds[$skuData['image_index']] ?? null;
            }

            $sku = $product->skus()->create([
                'sku_code'      => $skuCode,
                'image_id'      => $imageId,
                'warehouse_sku' => $skuData['warehouse_sku'] ?? null ?: null,
                'price'         => $skuData['price'],
                'stock'         => $skuData['stock'],
                'weight'        => $skuData['weight'],
                'length'        => $skuData['length'] ?? null,
                'width'         => $skuData['width'] ?? null,
                'height'        => $skuData['height'] ?? null,
            ]);

            foreach ($skuData['variant_values'] ?? [] as $attrName => $value) {
                if (isset($attributeMap[$attrName])) {
                    $sku->attributeValues()->create([
                        'attribute_id' => $attributeMap[$attrName],
                        'value'        => $value,
                    ]);
                }
            }
        }

        return $product->load(['skus.attributeValues', 'images', 'category']);
    }

    public function updateProduct(string $id, StoreProductDto $dto, string $slug, array $uploadedImages): Product
    {
        $product = $this->model->findOrFail($id);

        $performanceData = $this->handleBase64PerformanceImages($dto->performance_data);

        $product->category_id       = $dto->category_id;
        $product->product_code      = $dto->product_code;
        $product->name              = $dto->name;
        $product->slug              = $slug;
        $product->brand_id          = $dto->brand_id;
        $product->description       = $dto->description;
        $product->specifications    = $dto->specifications;
        $product->short_description = $dto->short_description;
        $product->warranty          = $dto->warranty;
        $product->tags              = $dto->tags;
        $product->is_active         = $dto->is_active;
        $product->performance_data  = $performanceData;

        $product->save();

        // Reorder existing images based on user-defined order
        $existingOrder = $dto->existing_image_order;
        if (!empty($existingOrder)) {
            foreach ($existingOrder as $order => $imageId) {
                $product->images()->where('id', $imageId)->update(['order' => $order]);
            }
        }

        // Append new uploaded media after the last existing item
        $newImageIds = [];
        if (!empty($uploadedImages)) {
            $nextOrder = count($existingOrder);
            foreach ($uploadedImages as $path) {
                $img = $product->images()->create(['image_path' => $path, 'order' => $nextOrder++]);
                $newImageIds[] = $img->id;
            }
        }

        // Reload relations in case brand_id / category_id changed in the update above
        $product->refresh();
        $brand    = $product->brand;
        $category = $product->category;

        // Delete SKUs removed by the user (those not present in the submitted list)
        $submittedSkuIds = collect($dto->skus)->pluck('id')->filter()->values()->toArray();
        $product->skus()
            ->when(! empty($submittedSkuIds), fn ($q) => $q->whereNotIn('id', $submittedSkuIds))
            ->delete();

        // Rebuild attributeMap for new SKU attribute value creation
        $attributeMap = [];
        foreach ($dto->attributes ?? [] as $attr) {
            $attribute = $this->attributeModel->firstOrCreate(['name' => $attr['name']]);
            $attributeMap[$attr['name']] = $attribute->id;
        }

        foreach ($dto->skus as $skuData) {
            $imageId = $skuData['image_id'] ?? null ?: null;
            if (! $imageId && isset($skuData['image_index'])) {
                $imageId = $newImageIds[$skuData['image_index']] ?? null;
            }

            if (!empty($skuData['id'])) {
                // Update existing SKU fields
                $sku = $product->skus()->where('id', $skuData['id'])->first();
                if ($sku) {
                    $sku->update([
                        'image_id'      => $imageId,
                        'warehouse_sku' => $skuData['warehouse_sku'] ?? null ?: null,
                        'price'         => $skuData['price'],
                        'stock'         => $skuData['stock'],
                        'weight'        => $skuData['weight'],
                        'length'        => $skuData['length'] ?? null,
                        'width'         => $skuData['width'] ?? null,
                        'height'        => $skuData['height'] ?? null,
                    ]);

                    // Sync attribute values — delete old and recreate
                    $sku->attributeValues()->delete();
                    foreach ($skuData['variant_values'] ?? [] as $attrName => $value) {
                        if (isset($attributeMap[$attrName])) {
                            $sku->attributeValues()->create([
                                'attribute_id' => $attributeMap[$attrName],
                                'value'        => $value,
                            ]);
                        }
                    }
                }
            } else {
                // Create new SKU (new variant combination)
                $variantValues = array_values($skuData['variant_values'] ?? []);
                $skuCode = $this->generateUniqueSkuCode(
                    $dto->name,
                    $brand?->name,
                    $category?->name ?? '',
                    $variantValues,
                    $product->online_code,
                );

                $sku = $product->skus()->create([
                    'sku_code'      => $skuCode,
                    'image_id'      => $imageId,
                    'warehouse_sku' => $skuData['warehouse_sku'] ?? null ?: null,
                    'price'         => $skuData['price'],
                    'stock'         => $skuData['stock'],
                    'weight'        => $skuData['weight'],
                    'length'        => $skuData['length'] ?? null,
                    'width'         => $skuData['width'] ?? null,
                    'height'        => $skuData['height'] ?? null,
                ]);

                foreach ($skuData['variant_values'] ?? [] as $attrName => $value) {
                    if (isset($attributeMap[$attrName])) {
                        $sku->attributeValues()->create([
                            'attribute_id' => $attributeMap[$attrName],
                            'value'        => $value,
                        ]);
                    }
                }
            }
        }

        return $product->load(['skus.attributeValues', 'images', 'category']);
    }

    public function deleteProduct(string $id)
    {
        $product = $this->model->findOrFail($id);

        return $product->delete();
    }

    private function handleBase64PerformanceImages(?array $data): ?array
    {
        if (!$data) return null;

        foreach (['gaming', 'office', 'editing'] as $type) {
            if (isset($data[$type]) && is_array($data[$type])) {
                foreach ($data[$type] as $index => $item) {
                    if (isset($item['image']) && str_starts_with($item['image'], 'data:image/')) {
                        // Extract base64 content
                        $parts = explode(',', $item['image']);
                        if (count($parts) < 2) continue;

                        $content = base64_decode($parts[1]);
                        if (!$content) continue;

                        // Get extension from mime type
                        preg_match('/data:image\/(.*?);base64/', $item['image'], $matches);
                        $ext = $matches[1] ?? 'png';
                        if ($ext === 'jpeg') $ext = 'jpg';

                        $path = "products/performance/" . Str::random(20) . ".{$ext}";
                        Storage::disk('public')->put($path, $content);

                        $data[$type][$index]['image'] = $path;
                    }
                }
            }
        }

        return $data;
    }

    private function generateOnlineCode(): string
    {
        do {
            $code = 'OL-' . strtoupper(Str::random(8));
        } while ($this->model->where('online_code', $code)->exists());

        return $code;
    }

    private function generateProductCode(): string
    {
        do {
            $code = 'PRD-' . strtoupper(Str::random(6));
        } while ($this->model->where('product_code', $code)->exists());

        return $code;
    }

    public function getLatestActiveProducts(int $limit)
    {
        return $this->model->query()
            ->where('is_active', true)
            ->with(['images', 'skus'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn ($product) => [
                'id'          => $product->id,
                'name'        => $product->name,
                'slug'        => $product->slug,
                'brand_id'    => $product->brand_id,
                'image'       => ImageHandler::getUrl(ImageHandler::firstImagePath($product->images))
                              ?? '/images/default.jpg',
                'min_price'   => $product->skus->min('price'),
                'total_stock' => $product->skus->sum('stock'),
                'category'    => $product->category->name ?? 'Umum',
            ]);
    }
}
