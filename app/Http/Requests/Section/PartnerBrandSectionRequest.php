<?php

namespace App\Http\Requests\Section;

use App\Dto\Section\PartnerBrandSectionDto;
use Illuminate\Foundation\Http\FormRequest;

class PartnerBrandSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'brand_ids'          => 'required_without:brand_id|array|min:1',
            'brand_ids.*'        => 'string|exists:brands,id',
            'brand_id'           => 'nullable|string|exists:brands,id',
            'product_ids'        => 'nullable|array',
            'product_ids.*'      => 'string|exists:products,id',
            'pinned_product_ids'   => 'nullable|array',
            'pinned_product_ids.*' => 'string|exists:products,id',
            'start_date'         => 'required|date',
            'end_date'           => 'required|date|after_or_equal:start_date',
            'is_active'          => 'required|boolean',
            'section_title'      => 'nullable|string|max:255',
            'banner_badge'       => 'nullable|string|max:100',
            'banner_title'       => 'nullable|string|max:255',
            'banner_subtitle'    => 'nullable|string|max:255',
            'banner_cta_text'    => 'nullable|string|max:100',
            'banner_cta_link'    => 'nullable|string|max:500',
            'banner_image'       => 'nullable|image|max:5120',
            'banner_bg_from'     => 'nullable|string|max:30',
            'banner_bg_to'       => 'nullable|string|max:30',
        ];
    }

    public function messages(): array
    {
        return [
            'brand_ids.required'         => 'Pilih minimal satu brand.',
            'brand_ids.required_without' => 'Pilih minimal satu brand.',
            'brand_ids.min'              => 'Pilih minimal satu brand.',
        ];
    }

    public function toDto(): PartnerBrandSectionDto
    {
        $brandIds = $this->input('brand_ids');
        if (empty($brandIds) && $this->input('brand_id')) {
            $brandIds = [$this->input('brand_id')];
        }

        return new PartnerBrandSectionDto(
            brand_ids:          is_array($brandIds) ? $brandIds : [],
            product_ids:        $this->input('product_ids', []),
            pinned_product_ids: $this->input('pinned_product_ids', []),
            start_date:         $this->input('start_date'),
            end_date:           $this->input('end_date'),
            is_active:          (bool) $this->input('is_active'),
            section_title:      $this->input('section_title'),
            banner_badge:       $this->input('banner_badge'),
            banner_title:       $this->input('banner_title'),
            banner_subtitle:    $this->input('banner_subtitle'),
            banner_cta_text:    $this->input('banner_cta_text'),
            banner_cta_link:    $this->input('banner_cta_link'),
            banner_image:       $this->file('banner_image'),
            banner_bg_from:     $this->input('banner_bg_from'),
            banner_bg_to:       $this->input('banner_bg_to'),
            brand_id:           $this->input('brand_id') ?: null,
        );
    }
}
