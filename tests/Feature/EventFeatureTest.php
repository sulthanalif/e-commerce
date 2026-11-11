<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::first() ?? User::factory()->create();
    
    // Ensure permission exists
    Permission::firstOrCreate(['name' => 'landingpage-event-page', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'landingpage-event-create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'landingpage-event-edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'landingpage-event-delete', 'guard_name' => 'web']);
    $this->user->givePermissionTo(['landingpage-event-page', 'landingpage-event-create', 'landingpage-event-edit', 'landingpage-event-delete']);
});

it('can create and update an event with 1600px width banner image and remove it', function () {
    $banner = UploadedFile::fake()->image('contoh_banner_event.jpg', 1600, 532);

    $response = $this->actingAs($this->user)->post(route('landingpage.events.store'), [
        'name' => 'Flash Sale Spesial',
        'slug' => 'flash-sale-spesial-' . rand(1000, 9999),
        'type' => 'flash_sale',
        'headline' => 'Super Flash Sale 80%',
        'subheadline' => 'Hanya berlaku hari ini',
        'theme_color' => '#ef4444',
        'is_active' => false,
        'banner_image' => $banner,
    ]);

    $response->assertRedirect(route('landingpage.events.index'));

    $event = Event::where('name', 'Flash Sale Spesial')->latest()->first();
    expect($event)->not->toBeNull();
    expect($event->banner_image)->not->toBeNull();
    Storage::disk('public')->assertExists($event->banner_image);

    // Update with removing banner image
    $response = $this->actingAs($this->user)->put(route('landingpage.events.update', $event->id), [
        'name' => 'Flash Sale Spesial Updated',
        'slug' => $event->slug,
        'type' => 'flash_sale',
        'headline' => 'Super Flash Sale Updated',
        'subheadline' => 'Hanya berlaku hari ini',
        'theme_color' => '#ef4444',
        'is_active' => false,
        'remove_banner_image' => true,
    ]);

    $response->assertRedirect(route('landingpage.events.index'));
    $event->refresh();
    expect($event->name)->toBe('Flash Sale Spesial Updated');
    expect($event->banner_image)->toBeNull();

    // Delete event
    $response = $this->actingAs($this->user)->delete(route('landingpage.events.destroy', $event->id));
    $response->assertRedirect(route('landingpage.events.index'));
    expect(Event::find($event->id))->toBeNull();
});

it('filters out of stock products on event page based on show_out_of_stock config', function () {
    $category = \App\Models\Category::first() ?? \App\Models\Category::create([
        'name' => 'Kategori Event Test',
        'slug' => 'kategori-event-test-' . rand(100, 999),
        'is_active' => true,
    ]);

    $productInStock = \App\Models\Product::create([
        'id' => (string) \Illuminate\Support\Str::ulid(),
        'name' => 'Produk In Stock',
        'product_code' => 'STK-' . rand(1000, 9999),
        'slug' => 'produk-in-stock-' . rand(1000, 9999),
        'category_id' => $category->id,
        'description' => 'Test',
        'is_active' => true,
    ]);

    $skuInStock = \App\Models\ProductSku::create([
        'id' => (string) \Illuminate\Support\Str::ulid(),
        'product_id' => $productInStock->id,
        'sku_code' => 'SKU-IN-' . rand(1000, 9999),
        'stock' => 10,
        'price' => 100000,
        'weight' => 500,
    ]);

    $productOutOfStock = \App\Models\Product::create([
        'id' => (string) \Illuminate\Support\Str::ulid(),
        'name' => 'Produk Habis',
        'product_code' => 'OUT-' . rand(1000, 9999),
        'slug' => 'produk-habis-' . rand(1000, 9999),
        'category_id' => $category->id,
        'description' => 'Test',
        'is_active' => true,
    ]);

    $skuOutOfStock = \App\Models\ProductSku::create([
        'id' => (string) \Illuminate\Support\Str::ulid(),
        'product_id' => $productOutOfStock->id,
        'sku_code' => 'SKU-OUT-' . rand(1000, 9999),
        'stock' => 0,
        'price' => 200000,
        'weight' => 500,
    ]);

    $discount = \App\Models\Discount::create([
        'title' => 'Diskon Event Stok Test',
        'description' => 'Test',
        'start_date' => now()->subDay(),
        'end_date' => now()->addDays(2),
        'is_active' => true,
    ]);

    \App\Models\DiscountItem::create([
        'id' => (string) \Illuminate\Support\Str::ulid(),
        'discount_id' => $discount->id,
        'product_sku_id' => $skuInStock->id,
        'type' => 'percentage',
        'value' => 10,
    ]);

    \App\Models\DiscountItem::create([
        'id' => (string) \Illuminate\Support\Str::ulid(),
        'discount_id' => $discount->id,
        'product_sku_id' => $skuOutOfStock->id,
        'type' => 'percentage',
        'value' => 20,
    ]);

    $slug = 'event-stok-test-' . rand(1000, 9999);
    $event = Event::create([
        'name' => 'Event Stok Test',
        'slug' => $slug,
        'type' => 'flash_sale',
        'discount_id' => $discount->id,
        'is_active' => true,
        'config' => ['show_out_of_stock' => false],
    ]);

    // 1. By default / show_out_of_stock = false: Out of stock product must NOT appear
    $response = $this->get(route('event.show', $slug));
    $response->assertOk();
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('frontend/events/FlashSalePage')
        ->has('products', 1)
        ->where('products.0.name', 'Produk In Stock')
    );

    // 2. When show_out_of_stock = true: Both products must appear
    $event->update(['config' => ['show_out_of_stock' => true]]);
    $response = $this->get(route('event.show', $slug));
    $response->assertOk();
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('frontend/events/FlashSalePage')
        ->has('products', 2)
    );

    $event->delete();
    $discount->delete();
    $productInStock->delete();
    $productOutOfStock->delete();
});

it('properly coerces show_out_of_stock string values in store and update and passes boolean to edit', function () {
    // 1. Store with string "false" (typical FormData serialization)
    $slug1 = 'event-str-false-' . rand(1000, 9999);
    $response = $this->actingAs($this->user)->post(route('landingpage.events.store'), [
        'name' => 'Event Str False',
        'slug' => $slug1,
        'type' => 'flash_sale',
        'is_active' => false,
        'config' => [
            'show_out_of_stock' => 'false',
        ],
    ]);
    $response->assertRedirect(route('landingpage.events.index'));

    $event1 = Event::where('slug', $slug1)->first();
    expect($event1->config['show_out_of_stock'])->toBeFalse();

    // Check edit endpoint returns boolean
    $editResponse = $this->actingAs($this->user)->get(route('landingpage.events.edit', $event1->id));
    $editResponse->assertOk();
    $editResponse->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('landingpage/Events/Form')
        ->where('event.config.show_out_of_stock', false)
    );

    // 2. Update with string "true"
    $response = $this->actingAs($this->user)->put(route('landingpage.events.update', $event1->id), [
        'name' => 'Event Str True',
        'slug' => $slug1,
        'type' => 'flash_sale',
        'is_active' => false,
        'config' => [
            'show_out_of_stock' => 'true',
        ],
    ]);
    $response->assertRedirect(route('landingpage.events.index'));

    $event1->refresh();
    expect($event1->config['show_out_of_stock'])->toBeTrue();

    $editResponse = $this->actingAs($this->user)->get(route('landingpage.events.edit', $event1->id));
    $editResponse->assertOk();
    $editResponse->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('landingpage/Events/Form')
        ->where('event.config.show_out_of_stock', true)
    );

    $event1->delete();
});


it('allows several active events in the same period and sends them all to the homepage', function () {
    Event::query()->update(['is_active' => false]);

    foreach (['flash_sale' => 3, 'harbolnas' => 1] as $type => $daysLeft) {
        $this->actingAs($this->user)->post(route('landingpage.events.store'), [
            'name'       => "Event {$type}",
            'slug'       => "event-{$type}-" . rand(1000, 9999),
            'type'       => $type,
            'start_date' => today()->subDay()->toDateString(),
            'end_date'   => today()->addDays($daysLeft)->toDateString(),
            'is_active'  => true,
        ])->assertSessionHasNoErrors()->assertRedirect(route('landingpage.events.index'));
    }

    $this->get('/')->assertInertia(fn ($page) => $page
        ->has('activeEvents', 2)
        // Yang paling cepat berakhir tampil di slide pertama.
        ->where('activeEvents.0.type', 'harbolnas')
        ->where('activeEvents.1.type', 'flash_sale')
    );
});

it('orders homepage event slides by sort_order before end date', function () {
    Event::query()->update(['is_active' => false]);

    // harbolnas berakhir lebih cepat, tapi admin menaruh flash_sale di urutan pertama.
    foreach (['flash_sale' => [3, 1], 'harbolnas' => [1, 2]] as $type => [$daysLeft, $order]) {
        $this->actingAs($this->user)->post(route('landingpage.events.store'), [
            'name'       => "Urut {$type}",
            'slug'       => "urut-{$type}-" . rand(1000, 9999),
            'type'       => $type,
            'start_date' => today()->subDay()->toDateString(),
            'end_date'   => today()->addDays($daysLeft)->toDateString(),
            'is_active'  => true,
            'sort_order' => $order,
        ])->assertSessionHasNoErrors();
    }

    $this->get('/')->assertInertia(fn ($page) => $page
        ->where('activeEvents.0.type', 'flash_sale')
        ->where('activeEvents.1.type', 'harbolnas')
    );
});
