<?php

namespace App\Http\Requests\JobCategory;

use App\Dto\JobCategory\UpdateJobCategoryDto;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJobCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'      => 'required|string|max:255',
            'is_active' => 'boolean',
        ];
    }

    public function toDto(): UpdateJobCategoryDto
    {
        return new UpdateJobCategoryDto($this->validated());
    }
}
