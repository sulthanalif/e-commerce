<?php

use App\Models\DiscountItem;
use App\Services\ProductCardService;

test('discounted prices round up to the next thousand without exceeding the original', function () {
    expect(DiscountItem::discountedPrice('percentage', 7, 9_250_000))->toBe(8_603_000.0) // 8.602.500
        ->and(DiscountItem::discountedPrice('percentage', 10, 5_000_000))->toBe(4_500_000.0) // sudah bulat
        ->and(DiscountItem::discountedPrice('fixed', 123_456, 1_000_000))->toBe(877_000.0) // 876.544
        ->and(DiscountItem::discountedPrice('percentage', 0.01, 1_234_567))->toBe(1_234_567.0) // tidak melebihi harga asli
        ->and(DiscountItem::discountedPrice('fixed', 2_000_000, 1_000_000))->toBe(0.0)
        ->and(DiscountItem::discountedPrice('percentage', 100, 1_000_000))->toBe(0.0);
});

test('sale badge shows the event name, otherwise the percent off', function () {
    expect(ProductCardService::saleBadge(9_250_000, 8_603_000, null))->toBe('-7%')
        ->and(ProductCardService::saleBadge(5_000_000, 4_500_000, 'Harbolnas'))->toBe('Harbolnas')
        ->and(ProductCardService::saleBadge(5_000_000, 4_999_000, null))->toBe('-1%') // potongan kecil tetap berlabel
        ->and(ProductCardService::saleBadge(5_000_000, 5_000_000, null))->toBeNull()
        ->and(ProductCardService::saleBadge(null, 100, null))->toBeNull();
});
