<?php

namespace App\Dto\Product;

readonly class StoreProductDto
{
    public function __construct(
        public string $name,
        public ?int $brand_id,
        public int $category_id,
        public string $description,
        public ?array $specifications,
        public string $product_code,
        public ?string $short_description,
        public ?string $warranty,
        public ?array $tags,
        public ?array $attributes,
        public array $skus,
        public array $images,
        public array $existing_image_order,
    ) {}
}
