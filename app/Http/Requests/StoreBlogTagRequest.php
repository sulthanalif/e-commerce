<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlogTagRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $tagId = $this->route('tag');

        return [
            'name'  => ['required', 'string', 'max:100'],
            'slug'  => ['nullable', 'string', 'max:100', Rule::unique('blog_tags', 'slug')->ignore($tagId)],
            'order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
