<?php

namespace App\Dto\Discount;

readonly class StoreDiscountDto
{
    public function __construct(
        public string  $title,
        public ?string $description,
        public string  $start_date,
        public string  $end_date,
        public bool    $is_active,
        public array   $items,  // [['product_id'=>int, 'type'=>string, 'value'=>float], ...]
        public bool    $is_priority = false,
    ) {}
}
