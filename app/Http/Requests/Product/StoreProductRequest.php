<?php

namespace App\Http\Requests\Product;

use App\Dto\Product\StoreProductDto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product   = $this->route('product');
        $productId = is_object($product) ? $product->id : $product;

        return [
            // Informasi Umum
            'name'              => ['required', 'string', 'max:255'],
            'product_code'      => ['nullable', 'string', 'max:30', Rule::unique('products', 'product_code')->ignore($productId)],
            'brand_id'          => ['nullable', 'exists:brands,id'],
            'category_id'       => ['required', 'exists:categories,id'],
            'extra_category_ids'   => ['nullable', 'array', 'max:20'],
            'extra_category_ids.*' => ['string', 'distinct', 'exists:categories,id'],
            'extra_brand_ids'      => ['nullable', 'array', 'max:20'],
            'extra_brand_ids.*'    => ['string', 'distinct', 'exists:brands,id'],
            'description'       => ['required', 'string'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'warranty'          => ['nullable', 'string', 'max:100'],
            'installment_note'  => ['nullable', 'string', 'max:255'],
            'tags'              => ['nullable', 'array'],
            'tags.*'            => ['string', 'max:50'],

            'is_active'         => ['boolean'],
            'code_change_action' => ['nullable', 'in:keep,cascade'],

            // Specifications
            'specifications'              => ['nullable', 'array'],
            'specifications.*.section'    => ['required', 'string', 'max:100'],
            'specifications.*.rows'       => ['required', 'array', 'min:1'],
            'specifications.*.rows.*.label' => ['required', 'string', 'max:255'],
            'specifications.*.rows.*.value' => ['required', 'string', 'max:255'],

            // Performance Data
            'performance_data'                          => ['nullable', 'array'],
            'performance_data.gaming'                   => ['nullable', 'array'],
            'performance_data.gaming.*.game'            => ['required', 'string', 'max:100'],
            'performance_data.gaming.*.image'           => ['nullable', 'string'],
            'performance_data.gaming.*.fps'             => ['nullable', 'array'],
            'performance_data.gaming.*.fps.1080p'       => ['nullable', 'integer', 'min:0'],
            'performance_data.gaming.*.fps.1440p'       => ['nullable', 'integer', 'min:0'],
            'performance_data.gaming.*.fps.4k'          => ['nullable', 'integer', 'min:0'],
            'performance_data.office'                   => ['nullable', 'array'],
            'performance_data.office.*.app'             => ['required', 'string', 'max:100'],
            'performance_data.office.*.image'           => ['nullable', 'string'],
            'performance_data.office.*.level'           => ['nullable', 'string', 'max:50'],
            'performance_data.editing'                  => ['nullable', 'array'],
            'performance_data.editing.*.app'            => ['required', 'string', 'max:100'],
            'performance_data.editing.*.image'          => ['nullable', 'string'],
            'performance_data.editing.*.level'          => ['nullable', 'string', 'max:50'],

            // Atribut (opsional — produk boleh tanpa varian)
            'attributes'            => ['nullable', 'array'],
            'attributes.*.name'     => ['required', 'string', 'max:50'],
            'attributes.*.values'   => ['required', 'array', 'min:1'],
            'attributes.*.values.*' => ['required', 'string'],

            // Media (gambar & video)
            'images'                => ['nullable', 'array'],
            'images.*'              => ['file', 'mimes:jpeg,png,jpg,gif,webp,mp4,mov,webm,avi', 'max:102400'],
            'existing_image_order'  => ['nullable', 'array'],
            'existing_image_order.*'=> ['string'],

            // SKU
            'skus'                  => ['required', 'array', 'min:1'],
            'skus.*.id'             => ['nullable', 'string', 'exists:product_skus,id'],
            'skus.*.warehouse_sku'  => ['nullable', 'string', 'max:100'],
            'skus.*.price'          => ['required', 'numeric', 'min:0'],
            'skus.*.stock'          => ['required', 'integer', 'min:0'],
            'skus.*.weight'         => ['required', 'numeric', 'min:1'],
            'skus.*.length'         => ['nullable', 'numeric', 'min:0'],
            'skus.*.width'          => ['nullable', 'numeric', 'min:0'],
            'skus.*.height'         => ['nullable', 'numeric', 'min:0'],
            'skus.*.variant_values' => ['nullable', 'array'],
            'skus.*.image_id'       => ['nullable', 'string', 'exists:product_images,id'],
            'skus.*.image_index'    => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        $validator->after(function ($validator) {
            $skus = $this->input('skus', []);

            // 1. Cek duplikat dalam satu request
            $whSkus = array_filter(array_column($skus, 'warehouse_sku'));
            if (count($whSkus) !== count(array_unique($whSkus))) {
                $validator->errors()->add('skus', 'SKU gudang (warehouse SKU) tidak boleh duplikat dalam satu produk.');
                return;
            }

            // 2. Cek uniqueness ke DB per SKU — ignore ID SKU itu sendiri
            foreach ($skus as $index => $skuData) {
                $wh = $skuData['warehouse_sku'] ?? null;
                if (! $wh) continue;

                $ignoreId = $skuData['id'] ?? null;
                $exists = \App\Models\ProductSku::where('warehouse_sku', $wh)
                    ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        "skus.{$index}.warehouse_sku",
                        'SKU gudang sudah digunakan oleh produk lain.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'product_code.unique'          => 'Kode produk sudah digunakan.',
            'skus.*.warehouse_sku.unique'  => 'SKU gudang sudah digunakan oleh produk lain.',
            'skus.*.price.min'             => 'Harga tidak boleh kurang dari 0.',
            'attributes.*.values.required' => 'Setiap atribut minimal harus memiliki satu nilai.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => filter_var($this->is_active ?? true, FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function toDto(): StoreProductDto
    {
        $validated = $this->validated();

        return new StoreProductDto(
            name:              $validated['name'],
            brand_id:          $validated['brand_id'] ?? null,
            category_id:       $validated['category_id'],
            description:       $validated['description'],
            specifications:    $validated['specifications'] ?? null,
            product_code:      $validated['product_code'],
            short_description: $validated['short_description'] ?? null,
            warranty:          $validated['warranty'] ?? null,
            installment_note:  $validated['installment_note'] ?? null,
            tags:              $validated['tags'] ?? null,
            attributes:            $validated['attributes'] ?? [],
            skus:                  $validated['skus'],
            images:                $validated['images'] ?? [],
            existing_image_order:  $validated['existing_image_order'] ?? [],
            is_active:             $validated['is_active'] ?? true,
            performance_data:      $validated['performance_data'] ?? null,
            code_change_action:    $validated['code_change_action'] ?? null,
            // Array kosong tidak ikut terkirim di FormData, jadi "tidak ada" berarti dikosongkan.
            extra_category_ids:    $validated['extra_category_ids'] ?? [],
            extra_brand_ids:       $validated['extra_brand_ids'] ?? [],
        );
    }
}
