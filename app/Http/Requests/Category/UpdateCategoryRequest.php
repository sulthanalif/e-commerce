<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Category\UpdateCategoryDto;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:png,jpeg|max:2048',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'icon' => 'nullable|string|max:255',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'is_active' => filter_var($this->is_active, FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function toDto(): UpdateCategoryDto
    {
        return new UpdateCategoryDto($this->validated());
    }
}
