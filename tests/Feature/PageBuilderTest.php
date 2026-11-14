<?php

use App\Models\Page;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'page-builder-page', 'guard_name' => 'web']);
    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('page-builder-page');
});

function pagePayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Promo', 'slug' => 'promo-uji', 'type' => 'page', 'redirect_to' => '', 'redirect_code' => 302,
        'layout' => 'landing', 'status' => 'published', 'meta_title' => '', 'meta_description' => '',
        'blocks' => [
            ['id' => 'a', 'type' => 'hero', 'props' => ['title' => 'Halo', 'evil' => 'x'], 'style' => []],
            ['id' => 'b', 'type' => 'columns', 'props' => ['gap' => '4'], 'style' => [], 'columns' => [
                ['span' => 6, 'blocks' => [['id' => 'c', 'type' => 'text', 'props' => ['html' => '<p>x</p>'], 'style' => []]]],
                ['span' => 6, 'blocks' => []],
            ]],
        ],
    ], $overrides);
}

test('admin creates a page with nested columns and it is served at its slug', function () {
    $this->actingAs($this->admin)->post(route('pages.store'), pagePayload())->assertSessionHasNoErrors();

    $page = Page::firstWhere('slug', 'promo-uji');
    expect($page->blocks[0]['props'])->not->toHaveKey('evil')
        ->and($page->blocks[1]['columns'][0]['blocks'][0]['type'])->toBe('text');

    $this->get('/promo-uji')->assertOk()->assertInertia(fn ($p) => $p->component('frontend/CustomPage'));
});

test('draft pages are 404, redirects redirect', function () {
    Page::create(pagePayload(['slug' => 'draf-uji', 'status' => 'draft', 'blocks' => []]));
    Page::create(pagePayload(['slug' => 'lama/uji', 'type' => 'redirect', 'redirect_to' => '/shop', 'redirect_code' => 301]));

    $this->get('/draf-uji')->assertNotFound();
    $this->get('/lama/uji')->assertRedirect('/shop')->assertStatus(301);
    $this->get('/tidak-ada-uji')->assertNotFound();
});

test('rejects slugs taken by app routes, nested columns, and unsafe links', function () {
    $this->actingAs($this->admin);

    $this->post(route('pages.store'), pagePayload(['slug' => 'shop']))->assertSessionHasErrors('slug');

    $nested = pagePayload(['slug' => 'nested-uji']);
    $nested['blocks'][1]['columns'][1]['blocks'] = [['type' => 'columns', 'columns' => [['span' => 12, 'blocks' => []]]]];
    $this->post(route('pages.store'), $nested)->assertSessionHasErrors('blocks.1.columns.1.blocks.0');

    $js = pagePayload(['slug' => 'js-uji', 'blocks' => [['type' => 'button', 'props' => ['label' => 'x', 'url' => 'javascript:alert(1)']]]]);
    $this->post(route('pages.store'), $js)->assertSessionHasErrors('blocks.0.props.url');
});

test('only superadmin may add raw html blocks', function () {
    $html = pagePayload(['slug' => 'html-uji', 'blocks' => [['type' => 'html', 'props' => ['code' => '<iframe></iframe>']]]]);

    $this->actingAs($this->admin)->post(route('pages.store'), $html)->assertSessionHasErrors('blocks');

    $this->admin->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $this->actingAs($this->admin->fresh())->post(route('pages.store'), $html)->assertSessionHasNoErrors();
});

function pbProduct(string $categoryId, int $price, int $stock = 5): array
{
    $product = \App\Models\Product::create([
        'name' => 'PB ' . uniqid(), 'product_code' => 'PB-' . uniqid(), 'slug' => 'pb-' . uniqid(),
        'category_id' => $categoryId, 'description' => 'x', 'is_active' => true,
    ]);
    $sku = \App\Models\ProductSku::create([
        'product_id' => $product->id, 'sku_code' => 'PB-' . uniqid(), 'stock' => $stock, 'price' => $price, 'weight' => 100,
    ]);
    return [$product, $sku];
}

test('products block: filter by category, exclusions, live discount, manual order', function () {
    $cat = \App\Models\Category::create(['name' => 'PB Cat', 'slug' => 'pb-cat-' . uniqid(), 'is_active' => true]);
    [$a, $skuA] = pbProduct($cat->id, 100000);
    [$b] = pbProduct($cat->id, 200000);
    [$c] = pbProduct($cat->id, 300000, stock: 0);

    $discount = \App\Models\Discount::create(['title' => 'PB Disc', 'description' => 'x', 'start_date' => now()->subDay(), 'end_date' => now()->addDay(), 'is_active' => true]);
    \App\Models\DiscountItem::create(['discount_id' => $discount->id, 'product_sku_id' => $skuA->id, 'type' => 'percentage', 'value' => 10]);

    $svc = app(\App\Services\PageService::class);
    $byId = fn ($list) => collect($list)->keyBy('id');

    $all = $byId($svc->resolveProducts(['category_ids' => [$cat->id], 'sort' => 'price_asc', 'limit' => 10]));
    expect($all->keys()->all())->toBe([$a->id, $b->id, $c->id])
        ->and($all[$a->id]['discounted_price'])->toEqual(90000)
        ->and($all[$b->id]['discounted_price'])->toBeNull();

    $filtered = $svc->resolveProducts(['category_ids' => [$cat->id], 'exclude_ids' => [$b->id], 'in_stock' => true, 'limit' => 10]);
    expect(array_column($filtered, 'id'))->toBe([$a->id]);

    expect(array_column($svc->resolveProducts(['category_ids' => [$cat->id], 'on_sale' => true]), 'id'))->toBe([$a->id]);
    expect(array_column($svc->resolveProducts(['source' => 'manual', 'product_ids' => [$c->id, $a->id]]), 'id'))->toBe([$c->id, $a->id]);

    // Data produk ditempel saat render, termasuk di dalam kolom.
    $url = $this->actingAs($this->admin)->postJson(route('pages.preview-draft'), ['page' => [
        'title' => 'P', 'type' => 'page', 'layout' => 'landing', 'blocks' => [
            ['type' => 'columns', 'columns' => [['span' => 12, 'blocks' => [
                ['type' => 'products', 'props' => ['source' => 'manual', 'product_ids' => [$a->id]]],
            ]]]],
        ],
    ]])->assertOk()->json('url');

    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p
        ->component('frontend/CustomPage')
        ->where('page.status', 'draft')
        ->where('page.blocks.0.columns.0.blocks.0.products.0.id', $a->id));
});

test('manual products block mixes whole products and single SKUs in the chosen order', function () {
    $cat = \App\Models\Category::create(['name' => 'PB Cat', 'slug' => 'pb-cat-' . uniqid(), 'is_active' => true]);
    [$a, $skuA1] = pbProduct($cat->id, 100000);
    $skuA2 = \App\Models\ProductSku::create(['product_id' => $a->id, 'sku_code' => 'PB-' . uniqid(), 'stock' => 0, 'price' => 150000, 'weight' => 100]);
    [$b] = pbProduct($cat->id, 200000);

    $cards = app(\App\Services\PageService::class)->resolveProducts(['source' => 'manual', 'product_ids' => [$skuA2->id, $b->id, $a->id, 'MISSING0000000000000000000']]);

    expect(array_column($cards, 'id'))->toBe([$a->id, $b->id, $a->id])
        ->and($cards[0]['variant_sku_id'])->toBe($skuA2->id)
        ->and($cards[0]['variant'])->toBe($skuA2->sku_code)
        ->and($cards[0]['min_price'])->toEqual(150000)
        ->and(array_column($cards[0]['skus'], 'id'))->toBe([$skuA2->id])
        ->and($cards[1])->not->toHaveKey('variant_sku_id')
        ->and(count($cards[2]['skus']))->toBe(2);

    // Kotak cari di picker juga menerima kode SKU varian.
    $this->actingAs($this->admin)->getJson(route('pages.products', ['q' => $skuA2->sku_code]))
        ->assertOk()->assertJsonPath('products.0.id', $a->id);
});

test('banner + products pages open in the simple form until another block is added', function () {
    $simple = Page::create(pagePayload(['slug' => 'sederhana-uji', 'blocks' => [
        ['id' => 'h', 'type' => 'hero', 'props' => ['title' => 'Promo'], 'style' => []],
        ['id' => 'p', 'type' => 'products', 'props' => ['source' => 'manual', 'product_ids' => []], 'style' => []],
    ]]));
    $full = Page::create(pagePayload(['slug' => 'lengkap-uji']));

    $this->actingAs($this->admin);
    $this->get(route('pages.create', ['mode' => 'simple']))->assertInertia(fn ($p) => $p->component('page-builder/Simple'));
    $this->get(route('pages.edit', $simple))->assertInertia(fn ($p) => $p->component('page-builder/Simple'));
    $this->get(route('pages.edit', [$simple, 'builder' => 1]))->assertInertia(fn ($p) => $p->component('page-builder/Edit'));
    $this->get(route('pages.edit', $full))->assertInertia(fn ($p) => $p->component('page-builder/Edit'));
});

test('hero keeps hide_text so banners with their own text show uncropped', function () {
    $payload = pagePayload(['slug' => 'banner-uji', 'blocks' => [
        ['id' => 'h', 'type' => 'hero', 'props' => ['title' => 'Promo', 'image' => '/storage/x.webp', 'hide_text' => true], 'style' => []],
    ]]);
    $this->actingAs($this->admin)->post(route('pages.store'), $payload)->assertSessionHasNoErrors();

    expect(Page::firstWhere('slug', 'banner-uji')->blocks[0]['props']['hide_text'])->toBeTrue();
});
