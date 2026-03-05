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
        $product = $this->route('product'); 
        
        $productId = is_object($product) ? $product->id : $product;
        
        return [
            // Informasi Umum
            'name'        => ['required', 'string', 'max:255'],
            'brand'       => ['nullable', 'string', 'max:100'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string'],

            // Validasi Atribut (Warna, Ukuran, dll)
            'attributes'            => ['required', 'array', 'min:1'],
            'attributes.*.name'     => ['required', 'string', 'max:50'],
            'attributes.*.values'   => ['required', 'array', 'min:1'],
            'attributes.*.values.*' => ['required', 'string'],

            // Validasi Gambar Produk
            'images'                => ['nullable', 'array', 'min:0'],
            'images.*'              => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],

            // Validasi Daftar SKU (Stok & Harga)
            'skus'                  => ['required', 'array', 'min:1'],
            'skus.*.sku_code' => [
                'required', 
                'string',
                // Logika Unique: Abaikan SKU yang milik produk ini sendiri
                Rule::unique('product_skus', 'sku_code')->ignore($productId, 'product_id')
            ],
            'skus.*.price'          => ['required', 'numeric', 'min:0'],
            'skus.*.stock'          => ['required', 'integer', 'min:0'],
            'skus.*.weight'         => ['required', 'numeric', 'min:1'],
            'skus.*.variant_values' => [$productId ? 'nullable' : 'required', 'array'], // Menyimpan JSON kombinasi
        ];
    }

    public function messages(): array
    {
        return [
            'skus.*.sku_code.unique' => 'Kode SKU sudah digunakan oleh produk lain.',
            'skus.*.sku_code.required' => 'SKU wajib diisi.',
            'skus.*.price.min' => 'Harga tidak boleh kurang dari 0.',
            'attributes.*.values.required' => 'Setiap atribut minimal harus memiliki satu nilai.',
        ];
    }

    public function toDto(): StoreProductDto
    {
        return new StoreProductDto(...$this->validated());
    }
}