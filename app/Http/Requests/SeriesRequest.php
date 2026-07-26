<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeriesRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('series');

        return [
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['required', 'string', 'max:255', Rule::unique('series', 'slug')->ignore($id)],
            'is_active'   => ['boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
            'tagline'     => ['nullable', 'string', 'max:255'],
            'hero_description' => ['nullable', 'string', 'max:1000'],
            'story'       => ['nullable', 'string', 'max:5000'],
            'theme_color' => ['nullable', 'string', 'max:20'],

            'config'      => ['nullable', 'array'],

            'feature_blocks'               => ['nullable', 'array'],
            'feature_blocks.*.title'       => ['nullable', 'string', 'max:255'],
            'feature_blocks.*.description' => ['nullable', 'string', 'max:2000'],
            'feature_blocks.*.layout'      => ['nullable', 'in:left,right'],
            'feature_blocks.*.image'       => ['nullable', 'string'],
            'feature_block_files'          => ['nullable', 'array'],
            'feature_block_files.*'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],

            'gallery'        => ['nullable', 'array'],
            'gallery.*'      => ['nullable', 'string'],
            'gallery_files'  => ['nullable', 'array'],
            'gallery_files.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],

            'specs'          => ['nullable', 'array'],
            'specs.*.label'  => ['nullable', 'string', 'max:255'],
            'specs.*.value'  => ['nullable', 'string', 'max:255'],

            'product_ids'    => ['nullable', 'array'],
            'product_ids.*'  => ['string', 'exists:products,id'],

            'hero_image'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_hero_image' => ['nullable', 'boolean'],
        ];
    }
}
