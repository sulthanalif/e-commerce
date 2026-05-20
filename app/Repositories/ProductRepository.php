<?php

namespace App\Repositories;

use App\Dto\Product\StoreProductDto;
use App\Interfaces\ProductRepositoryInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSku;
use App\Traits\GeneratesSkuCode;
use Illuminate\Support\Facades\DB;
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
            ->with(['category', 'images', 'skus', 'brand'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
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
                'name'         => $product->name,
                'slug'         => $product->slug,
                'category' => $product->category->name ?? 'Uncategorized',
                'image' => $product->primaryImage?->image_path ?? 'default.jpg',
                'min_price' => $product->skus->min('price'),
                'max_price' => $product->skus->max('price'),
                'total_stock' => $product->skus->sum('stock'),
                'total_variant' => $product->skus->count(),
                'brand' => $product->brand->name ?? 'No Brand',
                'is_active' => $product->is_active,
            ]);
    }

    public function findById(int $id)
    {
        return $this->model->with(['category', 'images', 'skus.attributeValues.attribute', 'brand'])->findOrFail($id);
    }

    public function findByIdForEdit(int $id)
    {
        $product = $this->findById($id);

        $attributes = $product->skus->flatMap->attributeValues
            ->groupBy('attribute.name')
            ->map(function ($values, $name) {
                return [
                    'name' => $name,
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

        $product = $this->model->create([
            'category_id'       => $dto->category_id,
            'product_code'      => $dto->product_code ?: $this->generateProductCode(),
            'name'              => $dto->name,
            'slug'              => $slug,
            'brand_id'          => $dto->brand_id,
            'description'       => $dto->description,
            'short_description' => $dto->short_description,
            'warranty'          => $dto->warranty,
            'tags'              => $dto->tags,
            'length'            => $dto->length,
            'width'             => $dto->width,
            'height'            => $dto->height,
            'is_active'         => true,
        ]);

        foreach ($uploadedImages as $path) {
            $product->images()->create(['image_path' => $path]);
        }

        $attributeMap = [];
        foreach ($dto->attributes as $attr) {
            $attribute = $this->attributeModel->firstOrCreate(['name' => $attr['name']]);
            $attributeMap[$attr['name']] = $attribute->id;
        }

        foreach ($dto->skus as $skuData) {
            $variantValues = array_values($skuData['variant_values'] ?? []);
            $skuCode = $this->generateUniqueSkuCode(
                $dto->name,
                $brand?->name,
                $category?->name ?? '',
                $variantValues
            );

            $sku = $product->skus()->create([
                'sku_code'      => $skuCode,
                'warehouse_sku' => $skuData['warehouse_sku'] ?? null,
                'price'         => $skuData['price'],
                'cost_price'    => $skuData['cost_price'] ?? null,
                'stock'         => $skuData['stock'],
                'weight'        => $skuData['weight'],
            ]);

            foreach ($skuData['variant_values'] as $attrName => $value) {
                $sku->attributeValues()->create([
                    'attribute_id' => $attributeMap[$attrName],
                    'value'        => $value,
                ]);
            }
        }

        return $product->load(['skus.attributeValues', 'images', 'category']);
    }

    public function updateProduct(int $id, StoreProductDto $dto, string $slug, array $uploadedImages): Product
    {
        $product = $this->model->findOrFail($id);

        $product->update([
            'category_id'       => $dto->category_id,
            'product_code'      => $dto->product_code ?: $product->product_code,
            'name'              => $dto->name,
            'slug'              => $slug,
            'brand_id'          => $dto->brand_id,
            'description'       => $dto->description,
            'short_description' => $dto->short_description,
            'warranty'          => $dto->warranty,
            'tags'              => $dto->tags,
            'length'            => $dto->length,
            'width'             => $dto->width,
            'height'            => $dto->height,
        ]);

        if (!empty($uploadedImages)) {
            foreach ($uploadedImages as $path) {
                $product->images()->create(['image_path' => $path]);
            }
        }

        foreach ($dto->skus as $skuData) {
            if (!empty($skuData['id'])) {
                $product->skus()->where('id', $skuData['id'])->update([
                    'warehouse_sku' => $skuData['warehouse_sku'] ?? null,
                    'price'         => $skuData['price'],
                    'cost_price'    => $skuData['cost_price'] ?? null,
                    'stock'         => $skuData['stock'],
                    'weight'        => $skuData['weight'],
                ]);
            }
        }

        return $product->load(['skus.attributeValues', 'images', 'category']);
    }

    public function deleteProduct(int $id)
    {
        $product = $this->model->findOrFail($id);

        return $product->delete();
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
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'brand_id' => $product->brand_id,
                'image' => $product->images->first()?->image_path
                        ? "/storage/" . $product->images->first()->image_path
                        : '/images/default-product.jpg',
                'min_price' => $product->skus->min('price'),
                'total_stock' => $product->skus->sum('stock'),
                'category' => $product->category->name ?? 'Umum',
            ]);
    }

}
