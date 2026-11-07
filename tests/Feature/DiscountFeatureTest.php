<?php

use App\Dto\Discount\StoreDiscountDto;
use App\Models\Category;
use App\Models\Discount;
use App\Models\DiscountItem;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\User;
use App\Services\DiscountService;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::first() ?? User::factory()->create();

    Permission::firstOrCreate(['name' => 'discount-page', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'discount-create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'discount-edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'discount-delete', 'guard_name' => 'web']);
    $this->user->givePermissionTo(['discount-page', 'discount-create', 'discount-edit', 'discount-delete']);
});

it('can create a discount with multiple items using chunked insert service', function () {
    $category = Category::first() ?? Category::create([
        'name' => 'Kategori Test',
        'slug' => 'kategori-test-' . rand(100, 999),
        'is_active' => true,
    ]);

    $product = Product::first() ?? Product::create([
        'id' => (string) Str::ulid(),
        'name' => 'Test Product',
        'product_code' => 'TEST-' . rand(100, 999),
        'slug' => 'test-product-' . rand(100, 999),
        'category_id' => $category->id,
        'description' => 'Test description for product',
        'is_active' => true,
    ]);

    $sku1 = ProductSku::create([
        'id' => (string) Str::ulid(),
        'product_id' => $product->id,
        'sku_code' => 'SKU-TEST-' . rand(1000, 9999),
        'price' => 100000,
        'stock' => 50,
        'weight' => 500,
    ]);

    $sku2 = ProductSku::create([
        'id' => (string) Str::ulid(),
        'product_id' => $product->id,
        'sku_code' => 'SKU-TEST-' . rand(1000, 9999),
        'price' => 200000,
        'stock' => 30,
        'weight' => 500,
    ]);

    $discountService = app(DiscountService::class);
    $dto = new StoreDiscountDto(
        title: 'Test Diskon Super',
        description: 'Diskon testing untuk validasi bulk insert',
        start_date: now()->subDay()->toDateTimeString(),
        end_date: now()->addDays(7)->toDateTimeString(),
        is_active: true,
        items: [
            [
                'product_sku_id' => $sku1->id,
                'type' => 'percentage',
                'value' => 20,
                'max_qty' => 5,
            ],
            [
                'product_sku_id' => $sku2->id,
                'type' => 'fixed',
                'value' => 25000,
                'max_qty' => null,
            ],
        ],
    );

    $discountId = $discountService->store($dto);
    $discount = Discount::findOrFail($discountId);

    expect($discount)->toBeInstanceOf(Discount::class);
    expect($discount->title)->toBe('Test Diskon Super');
    expect($discount->items()->count())->toBe(2);

    $item1 = $discount->items()->where('product_sku_id', $sku1->id)->first();
    expect($item1)->not->toBeNull();
    expect((float) $item1->value)->toBe(20.0);
    expect((string) $item1->type)->toBe('percentage');

    $item2 = $discount->items()->where('product_sku_id', $sku2->id)->first();
    expect($item2)->not->toBeNull();
    expect((float) $item2->value)->toBe(25000.0);
    expect((string) $item2->type)->toBe('fixed');

    // Test update discount
    $updateDto = new StoreDiscountDto(
        title: 'Test Diskon Updated',
        description: 'Updated deskripsi',
        start_date: now()->subDay()->toDateTimeString(),
        end_date: now()->addDays(10)->toDateTimeString(),
        is_active: true,
        items: [
            [
                'product_sku_id' => $sku1->id,
                'type' => 'percentage',
                'value' => 50,
                'max_qty' => 10,
            ],
        ],
    );

    $discountService->update($discountId, $updateDto);
    $discount->refresh();

    expect($discount->title)->toBe('Test Diskon Updated');
    expect($discount->items()->count())->toBe(1);

    // Test active discount computation
    $activeInfo = $discountService->getActiveDiscountForSku($sku1->id);
    expect($activeInfo)->not->toBeNull();
    expect((float) $activeInfo['value'])->toBe(50.0);

    $calc = $discountService->computeDiscountedPrice(100000, $activeInfo);
    expect((float) $calc['discounted_price'])->toBe(50000.0);

    // Test delete discount
    $discountService->delete($discountId);
    expect(Discount::find($discountId))->toBeNull();
    expect(DiscountItem::where('discount_id', $discountId)->count())->toBe(0);

    $sku1->delete();
    $sku2->delete();
});

it('can store, update and delete discounts via HTTP controller endpoints', function () {
    $category = Category::first() ?? Category::create([
        'name' => 'Kategori Controller Test',
        'slug' => 'kategori-ctrl-' . rand(100, 999),
        'is_active' => true,
    ]);

    $product = Product::first() ?? Product::create([
        'id' => (string) Str::ulid(),
        'name' => 'Product Controller Test',
        'product_code' => 'CTRL-' . rand(100, 999),
        'slug' => 'product-ctrl-' . rand(100, 999),
        'category_id' => $category->id,
        'description' => 'Test description for product',
        'is_active' => true,
    ]);

    $sku = ProductSku::create([
        'id' => (string) Str::ulid(),
        'product_id' => $product->id,
        'sku_code' => 'SKU-CTRL-' . rand(1000, 9999),
        'price' => 150000,
        'stock' => 20,
        'weight' => 500,
    ]);

    $response = $this->actingAs($this->user)->post(route('discounts.store'), [
        'title' => 'Diskon Controller Test',
        'description' => 'Testing HTTP endpoint store discount',
        'start_date' => now()->toDateTimeString(),
        'end_date' => now()->addDays(5)->toDateTimeString(),
        'is_active' => true,
        'items' => [
            [
                'product_sku_id' => $sku->id,
                'type' => 'percentage',
                'value' => 15,
                'max_qty' => 2,
            ],
        ],
    ]);

    $discount = Discount::where('title', 'Diskon Controller Test')->latest()->first();
    expect($discount)->not->toBeNull();
    $response->assertRedirect(route('discounts.index'));

    // Update via HTTP
    $response = $this->actingAs($this->user)->put(route('discounts.update', $discount->id), [
        'title' => 'Diskon Controller Updated',
        'description' => 'Updated HTTP endpoint store discount',
        'start_date' => now()->toDateTimeString(),
        'end_date' => now()->addDays(10)->toDateTimeString(),
        'is_active' => true,
        'items' => [
            [
                'product_sku_id' => $sku->id,
                'type' => 'fixed',
                'value' => 20000,
                'max_qty' => null,
            ],
        ],
    ]);

    $response->assertSessionHas('success', 'Diskon berhasil diperbarui.');
    $discount->refresh();
    expect($discount->title)->toBe('Diskon Controller Updated');
    expect($discount->items()->first()->type)->toBe('fixed');

    // Destroy via HTTP
    $response = $this->actingAs($this->user)->delete(route('discounts.destroy', $discount->id));
    $response->assertRedirect(route('discounts.index'));
    expect(Discount::find($discount->id))->toBeNull();

    $sku->delete();
});

it('rejects a sku already in another discount with overlapping dates', function () {
    $sku = ProductSku::create([
        'id' => (string) Str::ulid(),
        'product_id' => (Product::first() ?? Product::factory()->create())->id,
        'sku_code' => 'SKU-CLASH-' . rand(1000, 9999),
        'price' => 100000,
        'stock' => 10,
        'weight' => 500,
    ]);
    $payload = fn (string $title, $start, $end) => [
        'title' => $title, 'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'is_active' => true,
        'items' => [['product_sku_id' => $sku->id, 'type' => 'fixed', 'value' => 10000, 'max_qty' => null]],
    ];

    $this->actingAs($this->user)->post(route('discounts.store'), $payload('Event A', now(), now()->addDays(5)))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->user)->post(route('discounts.store'), $payload('Event B', now()->addDays(5), now()->addDays(9)))
        ->assertSessionHasErrors('items');

    $this->actingAs($this->user)->post(route('discounts.store'), $payload('Event C', now()->addDays(6), now()->addDays(9)))
        ->assertSessionHasNoErrors();
});
