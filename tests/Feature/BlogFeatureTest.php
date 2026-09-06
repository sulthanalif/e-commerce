<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'blog-page', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-post-create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-post-edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-post-delete', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-category-create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-category-edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-category-delete', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-tag-create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-tag-edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog-tag-delete', 'guard_name' => 'web']);
});

test('admin can search blog categories', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('blog-page');

    BlogCategory::create(['name' => 'Kategori Alfa Unik', 'slug' => 'kategori-alfa-unik']);
    BlogCategory::create(['name' => 'Kategori Beta Unik', 'slug' => 'kategori-beta-unik']);

    $response = $this->actingAs($user)->get(route('blogs.categories.index', ['search' => 'Alfa']));
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('blog/categories/Index')
        ->has('categories.data', 1)
        ->where('categories.data.0.name', 'Kategori Alfa Unik')
    );
});

test('admin can search blog tags', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('blog-page');

    BlogTag::create(['name' => 'Tag Gamma Unik', 'slug' => 'tag-gamma-unik']);
    BlogTag::create(['name' => 'Tag Delta Unik', 'slug' => 'tag-delta-unik']);

    $response = $this->actingAs($user)->get(route('blogs.tags.index', ['search' => 'Gamma']));
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('blog/tags/Index')
        ->has('tags.data', 1)
        ->where('tags.data.0.name', 'Tag Gamma Unik')
    );
});

test('admin can search and filter blog posts', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('blog-page');

    $post1 = BlogPost::create([
        'user_id' => $user->id,
        'title' => 'Panduan Rakit PC Gaming 2026',
        'slug' => 'panduan-rakit-pc-gaming-2026',
        'content' => 'Konten panduan rakit pc gaming',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $post2 = BlogPost::create([
        'user_id' => $user->id,
        'title' => 'Review Laptop Office Super Cepat',
        'slug' => 'review-laptop-office-super-cepat',
        'content' => 'Konten review laptop office',
        'status' => 'draft',
    ]);

    // Search by keyword
    $responseSearch = $this->actingAs($user)->get(route('blogs.posts.index', ['search' => 'Gaming']));
    $responseSearch->assertOk();
    $responseSearch->assertInertia(fn ($page) => $page
        ->component('blog/posts/Index')
        ->has('posts.data', 1)
        ->where('posts.data.0.id', $post1->id)
    );

    // Filter by status draft
    $responseStatus = $this->actingAs($user)->get(route('blogs.posts.index', ['status' => 'draft']));
    $responseStatus->assertOk();
    $responseStatus->assertInertia(fn ($page) => $page
        ->component('blog/posts/Index')
        ->where('posts.data.0.id', $post2->id)
    );
});

test('public user can search and filter published blogs', function () {
    $user = User::factory()->create();
    $cat = BlogCategory::create(['name' => 'Hardware Special', 'slug' => 'hardware-special']);
    $tag = BlogTag::create(['name' => 'VGA Special', 'slug' => 'vga-special']);

    $post = BlogPost::create([
        'user_id' => $user->id,
        'title' => 'VGA RTX 5090 Terkini',
        'slug' => 'vga-rtx-5090-terkini',
        'content' => 'Artikel tentang RTX 5090',
        'status' => 'published',
        'published_at' => now()->subHour(),
    ]);
    $post->categories()->attach($cat->id);
    $post->tags()->attach($tag->id);

    // Search
    $resSearch = $this->get(route('blog', ['search' => '5090']));
    $resSearch->assertOk();
    $resSearch->assertInertia(fn ($page) => $page
        ->component('frontend/Blog')
        ->has('posts.data', 1)
        ->where('posts.data.0.id', $post->id)
    );

    // Filter by Category
    $resCat = $this->get(route('blog', ['category' => 'hardware-special']));
    $resCat->assertOk();
    $resCat->assertInertia(fn ($page) => $page
        ->component('frontend/Blog')
        ->has('posts.data', 1)
        ->where('posts.data.0.id', $post->id)
    );

    // Filter by Tag
    $resTag = $this->get(route('blog', ['tag' => 'vga-special']));
    $resTag->assertOk();
    $resTag->assertInertia(fn ($page) => $page
        ->component('frontend/Blog')
        ->has('posts.data', 1)
        ->where('posts.data.0.id', $post->id)
    );
});

test('public user can view blog detail with list content', function () {
    $user = User::factory()->create();
    $post = BlogPost::create([
        'user_id' => $user->id,
        'title' => 'Review Spesifikasi PC',
        'slug' => 'review-spesifikasi-pc',
        'content' => '<h2>Spesifikasi</h2><ul><li>Point 1</li><li>Point 2</li></ul><ol><li>Langkah 1</li></ol>',
        'status' => 'published',
        'published_at' => now()->subHour(),
    ]);

    $response = $this->get(route('blog.detail', $post->slug));
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('frontend/BlogDetail')
        ->where('post.id', $post->id)
        ->where('post.content', fn ($content) => str_contains($content, '<ul><li>Point 1</li>'))
    );
});

