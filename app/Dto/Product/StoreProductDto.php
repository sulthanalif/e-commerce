<?php

namespace App\Dto\Product;

readonly class StoreProductDto
{
    public function __construct(
        public string $name,
        public ?int $brand_id,
        public int $category_id,
        public string $description,
        public array $attributes,
        public array $skus,
        public array $images,
    ) {}
}
