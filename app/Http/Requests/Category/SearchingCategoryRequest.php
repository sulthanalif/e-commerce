<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Category\SearchingCategoryDto;

class SearchingCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subtitle'       => 'required|string|max:100',
            'title'          => 'required|string|max:100',
            'button_text'    => 'required|string|max:50',
            'button_link'    => 'required|string',
            'is_active'      => 'required|boolean',
            'max_display'    => 'required|integer|min:1|max:50',
            'category_ids'        => 'nullable|array',
            'category_ids.*'      => 'string|exists:categories,id',
            'child_category_ids'  => 'nullable|array',
            'child_category_ids.*'=> 'string|exists:categories,id',
            'brand_ids'           => 'nullable|array',
            'brand_ids.*'         => 'string|exists:brands,id',
        ];
    }

    public function toDto(): SearchingCategoryDto
    {
        return new SearchingCategoryDto($this->validated());
    }
}
