<?php

namespace App\Repositories;

use App\Dto\Product\StoreProductDto;
use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\ProductAttribute;
use Illuminate\Support\Facades\DB;

class ProductRepository implements ProductRepositoryInterface
{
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
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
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
        // 1. Simpan Data Produk Utama
        $product = $this->model->create([
            'category_id' => $dto->category_id,
            'name'        => $dto->name,
            'slug'        => $slug,
            'brand_id'       => $dto->brand_id,
            'description' => $dto->description,
            'is_active'   => true,
        ]);

        // 2. Simpan Jalur Gambar ke Database
        foreach ($uploadedImages as $path) {
            $product->images()->create([
                'image_path' => $path
            ]);
        }

        // 3. Kelola Atribut (Warna, Ukuran, dll)
        $attributeMap = [];
        foreach ($dto->attributes as $attr) {
            $attribute = $this->attributeModel->firstOrCreate(['name' => $attr['name']]);
            $attributeMap[$attr['name']] = $attribute->id;
        }

        // 4. Simpan Daftar SKU & Hubungkan ke Nilai Varian
        foreach ($dto->skus as $skuData) {
            $sku = $product->skus()->create([
                'sku_code' => $skuData['sku_code'],
                'price'    => $skuData['price'],
                'stock'    => $skuData['stock'],
                'weight'   => $skuData['weight'],
            ]);

            // variant_values dikirim dari Vue sebagai Objek: {"Warna": "Merah", "Ukuran": "XL"}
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

        // 1. Update Data Utama Produk
        $product->update([
            'category_id' => $dto->category_id,
            'name'        => $dto->name,
            'slug'        => $slug,
            'brand_id'       => $dto->brand_id,
            'description' => $dto->description,
        ]);

        // 2. Tambah Gambar Baru ke Galeri
        if (!empty($uploadedImages)) {
            foreach ($uploadedImages as $path) {
                $product->images()->create([
                    'image_path' => $path
                ]);
            }
        }

        foreach ($dto->skus as $skuData) {
            $product->skus()->updateOrCreate(
                [
                    'sku_code' => $skuData['sku_code']
                ],
                [
                    'price'    => $skuData['price'],
                    'stock'    => $skuData['stock'],
                    'weight'   => $skuData['weight'],
                ]
            );
        }

        return $product->load(['skus.attributeValues', 'images', 'category']);
    }

    public function deleteProduct(int $id)
    {
        $product = $this->model->findOrFail($id);

        return $product->delete();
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
