<?php

namespace App\Services;

use App\Helpers\ImageHandler;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogPostView;
use App\Models\BlogTag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogPostService
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = BlogPost::with(['author', 'categories', 'tags'])->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhereHas('categories', fn ($catQuery) => $catQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('tags', fn ($tagQuery) => $tagQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('author', fn ($authorQuery) => $authorQuery->where('name', 'like', "%{$search}%"));
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function findById(string $id): ?BlogPost
    {
        return BlogPost::with(['author', 'categories', 'tags'])->find($id);
    }

    public function findBySlug(string $slug): ?BlogPost
    {
        return BlogPost::with(['author', 'categories', 'tags'])->where('slug', $slug)->first();
    }

    public function findPublishedBySlug(string $slug): ?BlogPost
    {
        return BlogPost::with(['author', 'categories', 'tags'])
            ->published()
            ->where('slug', $slug)
            ->first();
    }

    public function store(array $data): BlogPost
    {
        $rawCategories = $data['categories'] ?? $data['category_ids'] ?? [];
        $rawTags       = $data['tags'] ?? $data['tag_ids'] ?? [];
        unset($data['categories'], $data['category_ids'], $data['tags'], $data['tag_ids']);

        $categoryIds = $this->resolveCategoryIds($rawCategories);
        $tagIds      = $this->resolveTagIds($rawTags);

        $data['user_id'] = auth()->id();
        $data['slug']    = $this->uniqueSlug($data['slug'] ?? $data['title']);

        if (($data['status'] ?? '') === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if (isset($data['featured_image']) && $data['featured_image'] instanceof UploadedFile) {
            $data['featured_image'] = ImageHandler::upload($data['featured_image'], 'blog', null, 1200);
        }

        $post = BlogPost::create($data);
        $post->categories()->sync($categoryIds);
        $post->tags()->sync($tagIds);

        return $post->load(['author', 'categories', 'tags']);
    }

    public function update(BlogPost $post, array $data): BlogPost
    {
        $rawCategories = $data['categories'] ?? $data['category_ids'] ?? [];
        $rawTags       = $data['tags'] ?? $data['tag_ids'] ?? [];
        unset($data['categories'], $data['category_ids'], $data['tags'], $data['tag_ids']);

        $categoryIds = $this->resolveCategoryIds($rawCategories);
        $tagIds      = $this->resolveTagIds($rawTags);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title'], $post->id);

        if (($data['status'] ?? '') === 'published' && empty($data['published_at']) && ! $post->published_at) {
            $data['published_at'] = now();
        }

        if (isset($data['featured_image']) && $data['featured_image'] instanceof UploadedFile) {
            $data['featured_image'] = ImageHandler::upload($data['featured_image'], 'blog', $post->featured_image, 1200);
        } else {
            unset($data['featured_image']);
        }

        $post->update($data);
        $post->categories()->sync($categoryIds);
        $post->tags()->sync($tagIds);

        return $post->fresh(['author', 'categories', 'tags']);
    }

    public function delete(BlogPost $post): void
    {
        $post->delete();
    }

    public function paginatePublished(int $perPage = 10, array $filters = []): LengthAwarePaginator
    {
        $query = BlogPost::with(['author', 'categories', 'tags'])->published()->latest('published_at');

        if (! empty($filters['category'])) {
            $query->whereHas('categories', fn ($q) => $q->where('slug', $filters['category']));
        }

        if (! empty($filters['tag'])) {
            $query->whereHas('tags', fn ($q) => $q->where('slug', $filters['tag']));
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function latestPublished(int $limit = 3): Collection
    {
        return BlogPost::with(['categories'])
            ->published()
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function recordView(BlogPost $post, ?string $ipAddress = null, ?string $userAgent = null, ?string $userId = null): void
    {
        $today = today()->toDateString();
        $sessionKey = 'viewed_blog_' . $post->id . '_' . $today;

        if (session()->has($sessionKey)) {
            return;
        }

        session()->put($sessionKey, true);

        $alreadyRecorded = \App\Models\BlogPostView::where('blog_post_id', $post->id)
            ->where('viewed_date', $today)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when(! $userId && $ipAddress, fn ($q) => $q->where('ip_address', $ipAddress))
            ->exists();

        if (! $alreadyRecorded) {
            \App\Models\BlogPostView::create([
                'blog_post_id' => $post->id,
                'user_id'      => $userId,
                'ip_address'   => $ipAddress,
                'user_agent'   => $userAgent,
                'viewed_date'  => $today,
            ]);
        }

        $post->increment('views_count');
    }

    public function getAnalyticsSummary(): array
    {
        $totalPosts = BlogPost::count();
        $totalPublished = BlogPost::published()->count();
        $totalViews = (int) BlogPost::sum('views_count');
        $viewsToday = (int) \App\Models\BlogPostView::where('viewed_date', today()->toDateString())->count();
        $topPost = BlogPost::published()->orderByDesc('views_count')->first(['id', 'title', 'slug', 'views_count']);

        return [
            'total_posts'     => $totalPosts,
            'total_published' => $totalPublished,
            'total_views'     => $totalViews,
            'views_today'     => $viewsToday,
            'trend'           => $this->viewsTrend(),
            'top_post'        => $topPost ? [
                'title' => $topPost->title,
                'views' => (int) $topPost->views_count,
                'slug'  => $topPost->slug,
            ] : null,
        ];
    }

    /**
     * Pembaca unik semua artikel: 30 hari terakhir (per hari) dan 12 minggu terakhir (Senin-Minggu).
     * Satu query, dikelompokkan per tanggal. Label tanggal diformat di frontend (locale id-ID).
     */
    public function viewsTrend(): array
    {
        $weekStart = today()->startOfWeek()->subWeeks(11);

        $counts = BlogPostView::where('viewed_date', '>=', $weekStart->toDateString())
            ->selectRaw('viewed_date, count(*) as cnt')
            ->groupBy('viewed_date')
            ->pluck('cnt', 'viewed_date')
            ->mapWithKeys(fn ($cnt, $date) => [substr((string) $date, 0, 10) => (int) $cnt]);

        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = today()->subDays($i)->toDateString();
            $daily[] = ['start' => $d, 'end' => $d, 'views' => $counts[$d] ?? 0];
        }

        $weekly = [];
        for ($w = 0; $w < 12; $w++) {
            $start = $weekStart->copy()->addWeeks($w);
            $views = 0;
            for ($d = 0; $d < 7; $d++) {
                $views += $counts[$start->copy()->addDays($d)->toDateString()] ?? 0;
            }
            $weekly[] = [
                'start' => $start->toDateString(),
                'end'   => $start->copy()->addDays(6)->toDateString(),
                'views' => $views,
            ];
        }

        return ['daily' => $daily, 'weekly' => $weekly];
    }

    public function getPostAnalytics(BlogPost $post): array
    {
        $today = today()->toDateString();
        $date7 = today()->subDays(6)->toDateString();
        $date30 = today()->subDays(29)->toDateString();

        // 1. Core View Counts
        $totalViews = (int) $post->views_count;
        $viewsToday = (int) BlogPostView::where('blog_post_id', $post->id)->where('viewed_date', $today)->count();
        $viewsLast7Days = (int) BlogPostView::where('blog_post_id', $post->id)->where('viewed_date', '>=', $date7)->count();
        $viewsLast30Days = (int) BlogPostView::where('blog_post_id', $post->id)->where('viewed_date', '>=', $date30)->count();

        // 2. Trend Views per Day (Last 14 days)
        $dailyViewCounts = BlogPostView::where('blog_post_id', $post->id)
            ->where('viewed_date', '>=', today()->subDays(13)->toDateString())
            ->selectRaw('viewed_date, count(*) as cnt')
            ->groupBy('viewed_date')
            ->pluck('cnt', 'viewed_date');

        $chartData = [];
        for ($i = 13; $i >= 0; $i--) {
            $dt = today()->subDays($i);
            $dStr = $dt->toDateString();
            $chartData[] = [
                'date'     => $dStr,
                'label'    => $dt->format('d M'),
                'views'    => (int) ($dailyViewCounts[$dStr] ?? 0),
            ];
        }

        // 3. Content Analysis
        $rawText = strip_tags($post->content ?? '');
        $wordCount = str_word_count($rawText);
        $charCount = mb_strlen($rawText);
        preg_match_all('/<h[23][^>]*>/i', $post->content ?? '', $headings);
        preg_match_all('/<img[^>]*>/i', $post->content ?? '', $images);
        $headingCount = count($headings[0] ?? []);
        $imageCount = count($images[0] ?? []) + ($post->featured_image ? 1 : 0);

        // 4. Device Breakdown from Recent Views
        $viewsWithAgents = BlogPostView::where('blog_post_id', $post->id)
            ->whereNotNull('user_agent')
            ->latest()
            ->take(200)
            ->pluck('user_agent');

        $devices = ['desktop' => 0, 'mobile' => 0, 'tablet' => 0, 'other' => 0];
        foreach ($viewsWithAgents as $ua) {
            if (preg_match('/(iPad|Tablet|PlayBook|Silk)/i', $ua)) {
                $devices['tablet']++;
            } elseif (preg_match('/(Mobi|Android|iPhone|iPod|BlackBerry|IEMobile|Opera Mini)/i', $ua)) {
                $devices['mobile']++;
            } elseif (preg_match('/(Windows|Macintosh|Linux|X11)/i', $ua)) {
                $devices['desktop']++;
            } else {
                $devices['other']++;
            }
        }

        $totalDeviceHits = array_sum($devices);
        $deviceBreakdown = [
            'desktop'    => $devices['desktop'],
            'mobile'     => $devices['mobile'],
            'tablet'     => $devices['tablet'],
            'other'      => $devices['other'],
            'desktop_pct'=> $totalDeviceHits > 0 ? round(($devices['desktop'] / $totalDeviceHits) * 100) : 0,
            'mobile_pct' => $totalDeviceHits > 0 ? round(($devices['mobile'] / $totalDeviceHits) * 100) : 0,
            'tablet_pct' => $totalDeviceHits > 0 ? round(($devices['tablet'] / $totalDeviceHits) * 100) : 0,
        ];

        // 5. Recent Visitor Logs (Last 10)
        $recentVisitors = BlogPostView::with('user:id,name,email')
            ->where('blog_post_id', $post->id)
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($v) {
                $deviceType = 'Desktop';
                if ($v->user_agent) {
                    if (preg_match('/(iPad|Tablet|PlayBook|Silk)/i', $v->user_agent)) {
                        $deviceType = 'Tablet';
                    } elseif (preg_match('/(Mobi|Android|iPhone|iPod|BlackBerry|IEMobile|Opera Mini)/i', $v->user_agent)) {
                        $deviceType = 'Mobile';
                    }
                }

                $ipMasked = '—';
                if ($v->ip_address) {
                    $lastDot = strrpos($v->ip_address, '.');
                    $ipMasked = $lastDot !== false ? substr($v->ip_address, 0, $lastDot) . '.***' : $v->ip_address;
                }

                return [
                    'id'          => $v->id,
                    'user_name'   => $v->user?->name ?? 'Pengunjung Tamu (Guest)',
                    'ip_address'  => $ipMasked,
                    'device'      => $deviceType,
                    'viewed_date' => $v->viewed_date->toDateString(),
                    'created_at'  => $v->created_at ? $v->created_at->format('d M Y H:i') : '—',
                ];
            });

        return [
            'total_views'        => $totalViews,
            'views_today'        => $viewsToday,
            'views_last_7_days'  => $viewsLast7Days,
            'views_last_30_days' => $viewsLast30Days,
            'reading_time'       => $post->reading_time,
            'word_count'         => $wordCount,
            'char_count'         => $charCount,
            'heading_count'      => $headingCount,
            'image_count'        => $imageCount,
            'chart_data'         => $chartData,
            'device_breakdown'   => $deviceBreakdown,
            'recent_visitors'    => $recentVisitors,
        ];
    }

    private function uniqueSlug(string $value, ?string $exceptId = null): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $i    = 1;
        while (
            BlogPost::where('slug', $slug)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    private function resolveCategoryIds(array $categories): array
    {
        $ids = [];
        foreach ($categories as $cat) {
            $cat = trim((string) $cat);
            if ($cat === '') {
                continue;
            }

            if (Str::isUlid($cat)) {
                $found = BlogCategory::find($cat);
                if ($found) {
                    $ids[] = $found->id;
                    continue;
                }
            }

            $category = BlogCategory::where('name', $cat)
                ->orWhere('slug', Str::slug($cat))
                ->first();

            if (! $category) {
                $category = BlogCategory::create([
                    'name' => $cat,
                    'slug' => $this->uniqueCategorySlug($cat),
                ]);
            }

            $ids[] = $category->id;
        }

        return array_values(array_unique($ids));
    }

    private function resolveTagIds(array $tags): array
    {
        $ids = [];
        foreach ($tags as $tag) {
            $tag = trim((string) $tag);
            if ($tag === '') {
                continue;
            }

            if (Str::isUlid($tag)) {
                $found = BlogTag::find($tag);
                if ($found) {
                    $ids[] = $found->id;
                    continue;
                }
            }

            $tagModel = BlogTag::where('name', $tag)
                ->orWhere('slug', Str::slug($tag))
                ->first();

            if (! $tagModel) {
                $tagModel = BlogTag::create([
                    'name' => $tag,
                    'slug' => $this->uniqueTagSlug($tag),
                ]);
            }

            $ids[] = $tagModel->id;
        }

        return array_values(array_unique($ids));
    }

    private function uniqueCategorySlug(string $value): string
    {
        $base = Str::slug($value) ?: 'category';
        $slug = $base;
        $i = 1;
        while (BlogCategory::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    private function uniqueTagSlug(string $value): string
    {
        $base = Str::slug($value) ?: 'tag';
        $slug = $base;
        $i = 1;
        while (BlogTag::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
