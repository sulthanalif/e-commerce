<?php

namespace App\Dto\Product;

readonly class StoreProductDto
{
    public function __construct(
        public string $name,
        public ?int $brand_id,
        public int $category_id,
        public string $description,
        public ?string $product_code,
        public ?string $short_description,
        public ?string $warranty,
        public ?array $tags,
        public ?float $length,
        public ?float $width,
        public ?float $height,
        public array $attributes,
        public array $skus,
        public array $images,
    ) {}
}
