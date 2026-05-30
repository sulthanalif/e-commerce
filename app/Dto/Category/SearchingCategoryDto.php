<?php

namespace App\Dto\Category;

readonly class SearchingCategoryDto
{
    public string $subtitle;
    public string $title;
    public string $button_text;
    public string $button_link;
    public bool $is_active;
    public int $max_display;
    public ?array $category_ids;
    public ?array $child_category_ids;
    public ?array $brand_ids;

    public function __construct(array $data)
    {
        $this->subtitle           = $data['subtitle'];
        $this->title              = $data['title'];
        $this->button_text        = $data['button_text'];
        $this->button_link        = $data['button_link'];
        $this->is_active          = (bool) $data['is_active'];
        $this->max_display        = (int) $data['max_display'];
        $this->category_ids       = $data['category_ids'] ?? null;
        $this->child_category_ids = $data['child_category_ids'] ?? null;
        $this->brand_ids          = $data['brand_ids'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'subtitle'           => $this->subtitle,
            'title'              => $this->title,
            'button_text'        => $this->button_text,
            'button_link'        => $this->button_link,
            'is_active'          => $this->is_active,
            'max_display'        => $this->max_display,
            'category_ids'       => $this->category_ids,
            'child_category_ids' => $this->child_category_ids,
            'brand_ids'          => $this->brand_ids,
        ];
    }
}
