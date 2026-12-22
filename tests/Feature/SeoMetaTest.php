<?php

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Seo;

test('halaman produk mencetak judul, description, dan canonical di HTML awal', function () {
    $category = Category::create(['name' => 'SEO KATEGORI', 'slug' => 'seo-kategori', 'is_active' => true]);
    $product = Product::create([
        'name'        => 'Kipas "SEO" 120mm & Hub',
        'slug'        => 'kipas-seo-120mm',
        'category_id' => $category->id,
        'description' => '<p>Kipas casing 120mm dengan bearing hidrolik.</p><p>Kecepatan sampai 1800 RPM, konektor PWM 4 pin.</p>',
        'is_active'   => true,
    ]);

    $this->get("/product/{$product->id}?ref=abc")
        ->assertOk()
        ->assertSee('<title inertia>Kipas &quot;SEO&quot; 120mm &amp; Hub | Jaya PC Jakarta</title>', false)
        ->assertSee('<meta name="description" content="Kipas casing 120mm dengan bearing hidrolik. Kecepatan sampai 1800 RPM, konektor PWM 4 pin.">', false)
        ->assertSee('<link rel="canonical" href="' . url("/product/{$product->id}") . '">', false);
});

test('canonical shop mempertahankan satu kategori dan nomor halaman, tapi membuang filter lain', function () {
    Category::create(['name' => 'SEO KATEGORI', 'slug' => 'seo-kategori', 'is_active' => true]);
    $canonical = fn (string $href) => '<link rel="canonical" href="' . e(url($href)) . '">';

    $this->get('/shop?cat=seo-kategori&sort=harga-asc')
        ->assertSee('<title inertia>Jual SEO KATEGORI | Jaya PC Jakarta</title>', false)
        ->assertSee($canonical('/shop?cat=seo-kategori'), false);
    $this->get('/shop?cat=seo-kategori&page=2')->assertSee($canonical('/shop?cat=seo-kategori&page=2'), false);
    $this->get('/shop?cat=tidak-ada')->assertSee($canonical('/shop'), false);
    $this->get('/shop?q=rtx&cat=seo-kategori')->assertSee($canonical('/shop'), false);
});

test('artikel blog memakai meta_title dan jatuh ke excerpt bila meta_description kosong', function () {
    BlogPost::create([
        'user_id' => User::factory()->create()->id, 'title' => 'Judul Asli', 'slug' => 'seo-artikel', 'meta_title' => 'Judul Meta',
        'excerpt' => 'Ringkasan artikel SEO.', 'content' => '<p>Isi</p>', 'status' => 'published', 'published_at' => now()->subDay(),
    ]);

    $this->get('/blog/seo-artikel')
        ->assertOk()
        ->assertSee('<title inertia>Judul Meta - ', false)
        ->assertSee('<meta name="description" content="Ringkasan artikel SEO.">', false);
});

test('halaman publik statis punya description dan canonical', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertSee('<meta name="description" content="', false)
        ->assertSee('<link rel="canonical" href="' . url($path) . '">', false);
})->with(['/', '/shop', '/blog', '/careers', '/contact', '/affiliate', '/pc-builder']);

test('halaman pribadi dan 404 tidak mendapat canonical', function () {
    $this->get('/cart')->assertOk()->assertDontSee('rel="canonical"', false);
    $this->get('/halaman-ngawur-seo')->assertNotFound()->assertDontSee('rel="canonical"', false);
});

test('halaman event memakai nama event sebagai judul', function () {
    $seo = Seo::for(['component' => 'frontend/events/HarbolnasPage', 'props' => ['event' => ['name' => 'Promo 12.12', 'config' => []]]], 'Toko');

    expect($seo['title'])->toBe('Promo 12.12 — Harbolnas 6.6 - Toko')
        ->and($seo['description'])->toBe('Promo 12.12 di Jaya PC Jakarta.');
});

test('description produk melewati kalimat promo dan pengulangan nama produk', function (string $description, string $expected) {
    $seo = Seo::for(['component' => 'frontend/ProductDetail', 'props' => ['product' => [
        'name' => 'Fan (RGB) 12cm + Hub', 'description' => $description,
    ]]], 'Toko');

    expect($seo['description'])->toBe($expected);
})->with([
    'promo lalu nama' => [
        '<p>HARGA SPECIAL UNTUK PEMBELIAN QTTY? YUK CHAT ADMIN SEKARANG</p><p>Fan (RGB) 12cm + Hub</p><p>Garansi Resmi 1 Tahun</p><p>Noise &lt; 25dB, kecepatan 1800 RPM</p>',
        'Garansi Resmi 1 Tahun Noise < 25dB, kecepatan 1800 RPM',
    ],
    'pembuka tokopedia' => [
        'Dapatkan product ASLI hanya di Jaya PC.<br>https://www.tokopedia.com/jayapc<br>Fan (RGB) 12cm + Hub<br>Garansi Resmi 1 Tahun, bearing hidrolik, konektor PWM 4 pin',
        'Garansi Resmi 1 Tahun, bearing hidrolik, konektor PWM 4 pin',
    ],
    'paket rakitan' => [
        '<p>BENEFIT RAKIT DI JAYA PC:</p><p>FREE BIAYA RAKIT</p><p>SPESIFIKASI</p><p>VGA : RTX 3060 12GB, PROCESSOR : INTEL i5-12400F</p>',
        'SPESIFIKASI VGA : RTX 3060 12GB, PROCESSOR : INTEL i5-12400F',
    ],
    'tanpa isi lain' => [
        '<p>Fan (RGB) 12cm + Hub</p><p>Garansi 1 Tahun</p>',
        'Jual Fan (RGB) 12cm + Hub di Jaya PC Jakarta. Garansi 1 Tahun',
    ],
]);
