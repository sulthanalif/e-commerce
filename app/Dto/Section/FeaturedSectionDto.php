<?php

namespace App\Dto\Section;

use Illuminate\Support\Collection;

readonly class FeaturedSectionDto
{
    public string $subtitle;
    public string $title;
    public string $button_text;
    public string $button_link;
    public Collection $category_ids;
    public Collection $product_ids;
    public Collection $pinned_product_ids;
    public int $max_display;
    public bool $is_active;

    public function __construct(array $data)
    {
        $this->subtitle    = $data['subtitle'];
        $this->title       = $data['title'];
        $this->button_text = $data['button_text'];
        $this->button_link = $data['button_link'];

        // Membungkus array ID kategori dan produk ke dalam Collection
        $this->category_ids      = collect($data['category_ids'] ?? []);
        $this->product_ids       = collect($data['product_ids'] ?? []);
        $this->pinned_product_ids = collect($data['pinned_product_ids'] ?? []);

        $this->max_display = (int) $data['max_display'];
        $this->is_active   = (bool) $data['is_active'];
    }

    /**
     * Konversi DTO ke array untuk kebutuhan Repository.
     */
    public function toArray(): array
    {
        return [
            'subtitle'    => $this->subtitle,
            'title'       => $this->title,
            'button_text' => $this->button_text,
            'button_link' => $this->button_link,
            'category_ids' => $this->category_ids->toArray(),
            'product_ids'  => $this->product_ids->toArray(),
            'pinned_product_ids' => $this->pinned_product_ids->toArray(),
            'max_display' => $this->max_display,
            'is_active'   => $this->is_active,
        ];
    }
}
