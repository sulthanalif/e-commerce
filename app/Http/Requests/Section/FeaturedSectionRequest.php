<?php

namespace App\Http\Requests\Section;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Section\FeaturedSectionDto;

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

            'max_display'   => 'required|integer|min:1|max:20',
            'is_active'     => 'required|boolean',
        ];
    }

    public function toDto(): FeaturedSectionDto
    {
        return new FeaturedSectionDto($this->validated());
    }
}
