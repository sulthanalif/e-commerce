<?php

namespace App\Dto\Product;

readonly class StoreProductDto
{
    public function __construct(
        public string $name,
        public ?string $brand,
        public int $category_id,
        public string $description,
        public array $attributes,
        public array $skus,
        public array $images,
    ) {}
}