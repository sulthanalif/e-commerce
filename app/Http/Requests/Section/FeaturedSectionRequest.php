<?php

namespace App\Http\Requests\Section;

use App\Dto\Section\FeaturedSectionDto;
use App\Models\Product;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class FeaturedSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subtitle'      => 'required|string|max:100',
            'title'         => 'required|string|max:100',
            'button_text'   => 'required|string|max:50',
            'button_link'   => 'required|string',

            // Validasi Tab Kategori (Array ID dari tabel categories)
            'category_ids'   => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',

            // Validasi Produk Unggulan (Array ID dari tabel products)
            'product_ids'    => 'nullable|array',
            'product_ids.*'  => 'exists:products,id',

            // Produk yang di-pin, harus bagian dari product_ids
            'pinned_product_ids'    => 'nullable|array',
            'pinned_product_ids.*'  => 'exists:products,id',

            'max_display'   => 'required|integer|min:1|max:20',
            'is_active'     => 'required|boolean',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $productIds = $this->input('product_ids', []);
            $maxDisplay = (int) $this->input('max_display', 8);

            if (! empty($productIds)) {
                $overLimit = Product::whereIn('id', $productIds)
                    ->pluck('category_id')
                    ->countBy()
                    ->some(fn ($count) => $count > $maxDisplay);

                if ($overLimit) {
                    $validator->errors()->add('product_ids', "Ada kategori yang produknya melebihi limit {$maxDisplay} per kategori.");
                }
            }

            $pinnedNotSelected = collect($this->input('pinned_product_ids', []))
                ->contains(fn ($id) => ! in_array($id, $productIds));

            if ($pinnedNotSelected) {
                $validator->errors()->add('pinned_product_ids', 'Produk yang di-pin harus termasuk dalam produk yang dipilih.');
            }
        });
    }

    public function toDto(): FeaturedSectionDto
    {
        return new FeaturedSectionDto($this->validated());
    }
}
