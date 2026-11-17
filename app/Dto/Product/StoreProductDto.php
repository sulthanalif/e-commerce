<?php

namespace App\Dto\Product;

readonly class StoreProductDto
{
    public function __construct(
        public string $name,
        public ?string $brand_id,
        public string $category_id,
        public string $description,
        public ?array $specifications,
        public ?string $product_code,
        public ?string $short_description,
        public ?string $warranty,
        public ?string $installment_note,
        public ?array $tags,
        public ?array $attributes,
        public array $skus,
        public array $images,
        public array $existing_image_order,
        public bool $is_active = true,
        public ?array $performance_data = null,
        public ?string $code_change_action = null,
        public array $extra_category_ids = [],
        public array $extra_brand_ids = [],
    ) {}
}
