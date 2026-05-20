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
            'description'       => ['required', 'string'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'warranty'          => ['nullable', 'string', 'max:100'],
            'tags'              => ['nullable', 'array'],
            'tags.*'            => ['string', 'max:50'],
            'length'            => ['nullable', 'numeric', 'min:0'],
            'width'             => ['nullable', 'numeric', 'min:0'],
            'height'            => ['nullable', 'numeric', 'min:0'],

            // Validasi Atribut (Warna, Ukuran, dll)
            'attributes'            => ['required', 'array', 'min:1'],
            'attributes.*.name'     => ['required', 'string', 'max:50'],
            'attributes.*.values'   => ['required', 'array', 'min:1'],
            'attributes.*.values.*' => ['required', 'string'],

            // Validasi Gambar Produk
            'images'   => ['nullable', 'array', 'min:0'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],

            // Validasi Daftar SKU
            'skus'                  => ['required', 'array', 'min:1'],
            'skus.*.id'             => ['nullable', 'integer', 'exists:product_skus,id'],
            'skus.*.warehouse_sku'  => [
                'nullable', 'string', 'max:100',
                Rule::unique('product_skus', 'warehouse_sku')
                    ->ignore($productId, 'product_id'),
            ],
            'skus.*.price'          => ['required', 'numeric', 'min:0'],
            'skus.*.cost_price'     => ['nullable', 'numeric', 'min:0'],
            'skus.*.stock'          => ['required', 'integer', 'min:0'],
            'skus.*.weight'         => ['required', 'numeric', 'min:1'],
            'skus.*.variant_values' => [$productId ? 'nullable' : 'required', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_code.unique'         => 'Kode produk sudah digunakan.',
            'skus.*.warehouse_sku.unique' => 'SKU gudang sudah digunakan oleh produk lain.',
            'skus.*.price.min'            => 'Harga tidak boleh kurang dari 0.',
            'attributes.*.values.required' => 'Setiap atribut minimal harus memiliki satu nilai.',
        ];
    }

    public function toDto(): StoreProductDto
    {
        return new StoreProductDto(...$this->validated());
    }
}
