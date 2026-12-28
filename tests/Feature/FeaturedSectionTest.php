<?php

use App\Models\Category;
use App\Models\FeaturedSection;
use App\Models\Product;
use App\Models\User;
use Spatie\Permission\Models\Permission;

test('section tetap bisa disimpan walau ada kategori terhapus dan pin basi', function () {
    $user = User::factory()->create();
    foreach (['landingpage-featured-section-page', 'landingpage-featured-section-edit'] as $name) {
        $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }

    $cat     = Category::create(['name' => 'Uji PC', 'slug' => 'uji-pc', 'is_active' => true]);
    $deleted = Category::create(['name' => 'Uji Hapus', 'slug' => 'uji-hapus', 'is_active' => true]);
    $make    = fn (string $slug, bool $featured) => Product::create([
        'name' => $slug, 'slug' => $slug, 'description' => 'Uji.', 'category_id' => $cat->id,
        'is_active' => true, 'is_featured' => $featured,
    ]);
    $featured = $make('uji-unggulan', true);
    $stale    = $make('uji-bukan-unggulan', false);

    FeaturedSection::query()->delete();
    FeaturedSection::create([
        'subtitle' => 'a', 'title' => 'b', 'button_text' => 'c', 'button_link' => '/shop',
        'category_ids' => [$cat->id, $deleted->id], 'product_ids' => [$featured->id],
        'pinned_product_ids' => [$stale->id], 'max_display' => 8, 'is_active' => true,
    ]);
    $deleted->delete();

    // Kirim balik persis yang diterima form, plus satu pin baru.
    $form = $this->actingAs($user)->get(route('landingpage.featured-section.index'))
        ->assertOk()->viewData('page')['props']['featuredSection'];
    $form = json_decode(json_encode($form), true);

    expect($form['category_ids'])->toBe([$cat->id])
        ->and($form['pinned_product_ids'])->toBe([]);

    $form['pinned_product_ids'][] = $featured->id;

    $this->put(route('landingpage.featured-section.update'), $form)
        ->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(FeaturedSection::first()->pinned_product_ids)->toBe([$featured->id]);
});

test('produk yang di-pin tampil duluan di halaman depan sesuai urutan admin', function () {
    $cat = Category::create(['name' => 'Uji PC', 'slug' => 'uji-pc', 'is_active' => true]);
    [$a, $b, $c] = collect(['uji-a', 'uji-b', 'uji-c'])->map(fn ($slug) => Product::create([
        'name' => $slug, 'slug' => $slug, 'description' => 'Uji.', 'category_id' => $cat->id,
        'is_active' => true, 'is_featured' => true,
    ])->id)->all();

    FeaturedSection::query()->delete();
    FeaturedSection::create([
        'subtitle' => 'a', 'title' => 'b', 'button_text' => 'c', 'button_link' => '/shop',
        'category_ids' => [$cat->id], 'product_ids' => [$a, $b, $c],
        'pinned_product_ids' => [$c, $b], 'max_display' => 8, 'is_active' => true,
    ]);

    $products = json_decode(json_encode(
        $this->get('/')->assertOk()->viewData('page')['props']['featured_products']
    ), true);

    expect(array_column($products, 'id'))->toBe([$c, $b, $a])
        ->and(array_column($products, 'is_pinned'))->toBe([true, true, false]);
});
