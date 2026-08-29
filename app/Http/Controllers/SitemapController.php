<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Event;
use App\Models\JobPosting;
use App\Models\PcPackage;
use App\Models\Portfolio;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * Generate dynamic XML Sitemap for Google Search Console & search engine crawlers.
     */
    public function index(): Response
    {
        // Cache XML for 1 hour to optimize performance and prevent database overload
        $content = Cache::remember('google_sitemap_xml', 3600, function () {
            $urls = $this->collectSitemapUrls();

            return view('sitemap', ['urls' => $urls])->render();
        });

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex', // Sitemap itself shouldn't be indexed as a search result page
        ]);
    }

    /**
     * Collect all indexable URLs with metadata.
     */
    public function collectSitemapUrls(): array
    {
        $urls = [];

        // 1. Static Pages
        $staticPages = [
            [
                'loc'        => url('/'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'daily',
                'priority'   => '1.0',
            ],
            [
                'loc'        => url('/shop'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'daily',
                'priority'   => '0.9',
            ],
            [
                'loc'        => url('/pc-builder'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'weekly',
                'priority'   => '0.8',
            ],
            [
                'loc'        => url('/blog'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'daily',
                'priority'   => '0.8',
            ],
            [
                'loc'        => url('/portfolio'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'weekly',
                'priority'   => '0.7',
            ],
            [
                'loc'        => url('/careers'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'weekly',
                'priority'   => '0.7',
            ],
            [
                'loc'        => url('/contact'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'monthly',
                'priority'   => '0.6',
            ],
            [
                'loc'        => url('/affiliate'),
                'lastmod'    => now()->toIso8601String(),
                'changefreq' => 'monthly',
                'priority'   => '0.6',
            ],
        ];

        foreach ($staticPages as $page) {
            $urls[] = $page;
        }

        // 2. Active Products
        Product::where('is_active', true)
            ->with(['images'])
            ->chunk(200, function ($products) use (&$urls) {
                foreach ($products as $product) {
                    $images = [];
                    foreach ($product->images as $img) {
                        $ext = strtolower(pathinfo($img->image_path, PATHINFO_EXTENSION));
                        if (! in_array($ext, ['mp4', 'mov', 'webm', 'avi'])) {
                            $images[] = [
                                'loc'   => asset('storage/' . $img->image_path),
                                'title' => $product->name,
                            ];
                        }
                    }

                    $urls[] = [
                        'loc'        => url('/product/' . $product->id),
                        'lastmod'    => ($product->updated_at ?? now())->toIso8601String(),
                        'changefreq' => 'weekly',
                        'priority'   => '0.8',
                        'images'     => $images,
                    ];
                }
            });

        // 3. Published Blog Posts
        BlogPost::published()
            ->select(['id', 'slug', 'title', 'featured_image', 'published_at', 'updated_at'])
            ->chunk(100, function ($posts) use (&$urls) {
                foreach ($posts as $post) {
                    $images = [];
                    if (! empty($post->featured_image)) {
                        $images[] = [
                            'loc'   => str_starts_with($post->featured_image, 'http')
                                ? $post->featured_image
                                : asset('storage/' . $post->featured_image),
                            'title' => $post->title,
                        ];
                    }

                    $urls[] = [
                        'loc'        => url('/blog/' . $post->slug),
                        'lastmod'    => ($post->updated_at ?? $post->published_at ?? now())->toIso8601String(),
                        'changefreq' => 'monthly',
                        'priority'   => '0.7',
                        'images'     => $images,
                    ];
                }
            });

        // 4. Active Events
        Event::active()
            ->select(['id', 'slug', 'name', 'banner_image', 'updated_at'])
            ->chunk(50, function ($events) use (&$urls) {
                foreach ($events as $event) {
                    $images = [];
                    if (! empty($event->banner_image)) {
                        $images[] = [
                            'loc'   => str_starts_with($event->banner_image, 'http')
                                ? $event->banner_image
                                : asset('storage/' . $event->banner_image),
                            'title' => $event->name,
                        ];
                    }

                    $urls[] = [
                        'loc'        => url('/event/' . $event->slug),
                        'lastmod'    => ($event->updated_at ?? now())->toIso8601String(),
                        'changefreq' => 'weekly',
                        'priority'   => '0.6',
                        'images'     => $images,
                    ];
                }
            });

        // 5. Active Job Postings / Careers
        JobPosting::active()
            ->select(['id', 'slug', 'updated_at'])
            ->chunk(50, function ($jobs) use (&$urls) {
                foreach ($jobs as $job) {
                    $urls[] = [
                        'loc'        => url('/careers/' . $job->slug),
                        'lastmod'    => ($job->updated_at ?? now())->toIso8601String(),
                        'changefreq' => 'weekly',
                        'priority'   => '0.6',
                    ];
                }
            });

        // 6. Portfolio Builds (if active)
        $portfolio = Portfolio::first();
        if ($portfolio && $portfolio->is_active && ! empty($portfolio->pc_package_ids)) {
            $packages = PcPackage::whereIn('id', $portfolio->pc_package_ids)->get(['id', 'name', 'updated_at']);
            foreach ($packages as $pkg) {
                $urls[] = [
                    'loc'        => url('/portfolio/' . $pkg->id),
                    'lastmod'    => ($pkg->updated_at ?? now())->toIso8601String(),
                    'changefreq' => 'weekly',
                    'priority'   => '0.6',
                ];
            }
        }

        return $urls;
    }
}
