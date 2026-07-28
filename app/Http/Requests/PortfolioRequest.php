<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortfolioRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:255'],
            'is_active'        => ['boolean'],
            'tagline'          => ['nullable', 'string', 'max:255'],
            'hero_description' => ['nullable', 'string', 'max:1000'],
            'story'            => ['nullable', 'string', 'max:5000'],

            'config'           => ['nullable', 'array'],

            'feature_blocks'               => ['nullable', 'array'],
            'feature_blocks.*.title'       => ['nullable', 'string', 'max:255'],
            'feature_blocks.*.description' => ['nullable', 'string', 'max:2000'],
            'feature_blocks.*.layout'      => ['nullable', 'in:left,right'],
            'feature_blocks.*.image'       => ['nullable', 'string'],
            'feature_block_files'          => ['nullable', 'array'],
            'feature_block_files.*'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],

            'gallery'         => ['nullable', 'array'],
            'gallery.*'       => ['nullable', 'string'],
            'gallery_files'   => ['nullable', 'array'],
            'gallery_files.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],

            'specs'         => ['nullable', 'array'],
            'specs.*.label' => ['nullable', 'string', 'max:255'],
            'specs.*.value' => ['nullable', 'string', 'max:255'],

            'pc_package_ids'   => ['nullable', 'array'],
            'pc_package_ids.*' => ['string', 'exists:pc_packages,id'],

            'hero_image'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_hero_image' => ['nullable', 'boolean'],
        ];
    }
}
