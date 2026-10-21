<?php

use App\Models\BlogPost;
use App\Models\BlogPostView;
use App\Services\BlogPostService;
use Illuminate\Support\Carbon;

it('mengelompokkan pembaca per hari (30 hari) dan per minggu Senin-Minggu (12 minggu)', function () {
    Carbon::setTestNow('2026-10-21 10:00:00'); // Rabu

    $post = BlogPost::create(['user_id' => \App\Models\User::factory()->create()->id, 'title' => 'Uji Tren', 'slug' => 'uji-tren-' . uniqid(), 'content' => 'x', 'status' => 'published', 'published_at' => now()]);
    $view = fn (string $date, int $n) => collect(range(1, $n))->each(fn ($i) => BlogPostView::create([
        'blog_post_id' => $post->id, 'ip_address' => "10.0.0.$i", 'viewed_date' => $date,
    ]));

    $view('2026-10-21', 3); // hari ini, minggu berjalan (19-25 Okt)
    $view('2026-10-19', 2); // Senin minggu ini
    $view('2026-10-18', 4); // Minggu, masuk minggu lalu (12-18 Okt)
    $view('2026-09-22', 1); // hari pertama jendela 30 hari
    $view('2026-09-21', 5); // di luar 30 hari, masih di 12 minggu
    $view('2026-07-26', 9); // di luar 12 minggu (mulai 3 Agu)

    $trend = app(BlogPostService::class)->viewsTrend();

    expect($trend['daily'])->toHaveCount(30)
        ->and($trend['daily'][0])->toBe(['start' => '2026-09-22', 'end' => '2026-09-22', 'views' => 1])
        ->and(end($trend['daily']))->toBe(['start' => '2026-10-21', 'end' => '2026-10-21', 'views' => 3])
        ->and(array_sum(array_column($trend['daily'], 'views')))->toBe(10);

    expect($trend['weekly'])->toHaveCount(12)
        ->and($trend['weekly'][0]['start'])->toBe('2026-08-03')
        ->and($trend['weekly'][11])->toBe(['start' => '2026-10-19', 'end' => '2026-10-25', 'views' => 5])
        ->and($trend['weekly'][10])->toBe(['start' => '2026-10-12', 'end' => '2026-10-18', 'views' => 4])
        ->and(array_sum(array_column($trend['weekly'], 'views')))->toBe(15);

    Carbon::setTestNow();
});
