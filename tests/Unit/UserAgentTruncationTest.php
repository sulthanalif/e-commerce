<?php

use App\Models\BlogPostView;

// UA browser dalam-aplikasi Instagram yang bikin SQLSTATE 22001 di produksi (14 Sep 2026).
it('memotong user agent panjang ke lebar kolom', function () {
    $ua = str_repeat('Mozilla/5.0 (Linux; Android 16; SM-F966B) Instagram 446.0.0.49.77 ', 10);

    $view = new BlogPostView(['user_agent' => $ua]);

    expect(mb_strlen($view->user_agent))->toBe(255)
        ->and($view->user_agent)->toBe(mb_substr($ua, 0, 255));
});

it('membiarkan user agent kosong', function () {
    expect((new BlogPostView(['user_agent' => null]))->user_agent)->toBeNull();
});
