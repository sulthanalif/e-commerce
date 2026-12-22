<?php

// File statis di public/ dilayani web server lebih dulu, sehingga route dinamis tidak pernah terpanggil.
test('tidak ada sitemap statis yang menutupi route dinamis', function () {
    expect(file_exists(public_path('sitemap.xml')))->toBeFalse();
});

test('sitemap memuat halaman utama dan shop', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>' . url('/shop') . '</loc>', false);
});
