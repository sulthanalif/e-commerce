<?php

namespace App\Dto\Section;

readonly class PartnerBrandSectionDto
{
    public function __construct(
        public array   $brand_ids,
        public array   $product_ids,
        public array   $pinned_product_ids,
        public ?string $start_date,
        public ?string $end_date,
        public bool    $is_active,
        public ?string $section_title,
        public ?string $banner_badge,
        public ?string $banner_title,
        public ?string $banner_subtitle,
        public ?string $banner_cta_text,
        public ?string $banner_cta_link,
        public mixed   $banner_image,
        public ?string $banner_bg_from,
        public ?string $banner_bg_to,
        public ?string $brand_id = null,
    ) {}

    public function toArray(): array
    {
        $filteredBrandIds = array_values(array_filter($this->brand_ids));
        $primaryBrandId   = $this->brand_id ?: ($filteredBrandIds[0] ?? null);

        return [
            'brand_id'        => $primaryBrandId,
            'brand_ids'       => $filteredBrandIds,
            'product_ids'     => $this->product_ids,
            // Pin cuma boleh nempel di produk yang beneran dipilih.
            'pinned_product_ids' => array_values(array_intersect($this->pinned_product_ids, $this->product_ids)),
            'start_date'      => $this->start_date ?: null,
            'end_date'        => $this->end_date   ?: null,
            'is_active'       => $this->is_active,
            'section_title'   => $this->section_title,
            'banner_badge'    => $this->banner_badge,
            'banner_title'    => $this->banner_title,
            'banner_subtitle' => $this->banner_subtitle,
            'banner_cta_text' => $this->banner_cta_text,
            'banner_cta_link' => $this->banner_cta_link,
            'banner_image'    => $this->banner_image,
            'banner_bg_from'  => $this->banner_bg_from ?: '#0a0a14',
            'banner_bg_to'    => $this->banner_bg_to   ?: '#0d1b3e',
        ];
    }
}
