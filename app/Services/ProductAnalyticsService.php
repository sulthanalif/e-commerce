<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductEvent;
use App\Models\ProductReview;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductAnalyticsService
{
    /**
     * Catat aktivitas produk (view detail atau klik tambah ke keranjang).
     * Mencegah spam view dari sesi atau IP yang sama dalam jeda 30 menit.
     */
    public function recordEvent(string $productId, string $eventType, ?Request $request = null): bool
    {
        $request = $request ?? request();
        $userId = $request->user()?->id;
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $ip = $request->ip();
        $userAgent = $request->userAgent();

        if ($eventType === 'view') {
            $recent = ProductEvent::where('product_id', $productId)
                ->where('event_type', 'view')
                ->where('created_at', '>=', now()->subMinutes(30))
                ->where(function ($q) use ($userId, $sessionId, $ip) {
                    if ($userId) {
                        $q->where('user_id', $userId);
                    } elseif ($sessionId) {
                        $q->where('session_id', $sessionId);
                    } else {
                        $q->where('ip_address', $ip);
                    }
                })
                ->exists();

            if ($recent) {
                return false;
            }
        }

        ProductEvent::create([
            'product_id' => $productId,
            'event_type' => $eventType,
            'user_id'    => $userId,
            'session_id' => $sessionId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
        ]);

        return true;
    }

    /**
     * Ambil data rentang tanggal berdasarkan smart filter.
     * Default adalah bulan ini (this_month).
     */
    public function resolveDateRange(array $filters): array
    {
        $preset = $filters['preset'] ?? null;
        $now = Carbon::now();

        if (empty($preset)) {
            if (!empty($filters['date_from']) || !empty($filters['date_to'])) {
                $preset = 'custom';
            } else {
                $preset = 'this_month';
            }
        }

        switch ($preset) {
            case 'today':
                $dateFrom = $now->copy()->startOfDay()->toDateString();
                $dateTo   = $now->copy()->endOfDay()->toDateString();
                $label    = 'Hari Ini';
                break;

            case 'last_7_days':
                $dateFrom = $now->copy()->subDays(6)->startOfDay()->toDateString();
                $dateTo   = $now->copy()->endOfDay()->toDateString();
                $label    = '7 Hari Terakhir';
                break;

            case 'last_30_days':
                $dateFrom = $now->copy()->subDays(29)->startOfDay()->toDateString();
                $dateTo   = $now->copy()->endOfDay()->toDateString();
                $label    = '30 Hari Terakhir';
                break;

            case 'last_month':
                $dateFrom = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
                $dateTo   = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();
                $label    = 'Bulan Lalu';
                break;

            case 'this_year':
                $dateFrom = $now->copy()->startOfYear()->toDateString();
                $dateTo   = $now->copy()->endOfYear()->toDateString();
                $label    = 'Tahun Ini';
                break;

            case 'custom':
                $dateFrom = !empty($filters['date_from'])
                    ? Carbon::parse($filters['date_from'])->toDateString()
                    : $now->copy()->startOfMonth()->toDateString();
                $dateTo = !empty($filters['date_to'])
                    ? Carbon::parse($filters['date_to'])->toDateString()
                    : $now->copy()->endOfMonth()->toDateString();
                $label = 'Kustom';
                break;

            case 'this_month':
            default:
                $preset   = 'this_month';
                $dateFrom = $now->copy()->startOfMonth()->toDateString();
                $dateTo   = $now->copy()->endOfMonth()->toDateString();
                $label    = 'Bulan Ini';
                break;
        }

        return [
            'preset'    => $preset,
            'preset_label' => $label,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ];
    }

    /**
     * Dapatkan ringkasan KPI dan analisis produk lengkap.
     */
    public function getAnalytics(array $rawFilters): array
    {
        $dateRange = $this->resolveDateRange($rawFilters);
        $dateFrom  = $dateRange['date_from'];
        $dateTo    = $dateRange['date_to'];
        $fromTs    = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $toTs      = Carbon::parse($dateTo)->endOfDay()->toDateTimeString();

        $categoryId = $rawFilters['category_id'] ?? null;
        $brandId    = $rawFilters['brand_id'] ?? null;
        $search     = $rawFilters['search'] ?? null;
        $sortBy     = $rawFilters['sort_by'] ?? 'views';
        $sortDir    = strtolower($rawFilters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        // 1. Ringkasan Keseluruhan (KPI Cards)
        $totalViews = ProductEvent::where('event_type', 'view')
            ->whereBetween('created_at', [$fromTs, $toTs])
            ->count();

        $totalCartAdds = ProductEvent::where('event_type', 'cart_add')
            ->whereBetween('created_at', [$fromTs, $toTs])
            ->count();

        $overallCartRate = $totalViews > 0
            ? round(($totalCartAdds / $totalViews) * 100, 1)
            : 0;

        $salesQuery = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.status', 'completed')
            ->whereBetween('orders.completed_at', [$fromTs, $toTs]);

        $totalSoldQty = (int) $salesQuery->sum('order_items.quantity');
        $totalRevenue = (float) $salesQuery->sum(DB::raw('order_items.quantity * order_items.price_at_purchase'));

        $avgStoreRating = round(
            (float) ProductReview::where('is_approved', true)->avg('rating') ?: 0,
            2
        );
        $totalStoreReviews = ProductReview::where('is_approved', true)->count();

        // 2. Query Utama Produk dengan Subquery Metrik
        $query = Product::query()
            ->with(['category:id,name', 'brand:id,name', 'primaryImage:id,product_id,image_path'])
            ->select('products.id', 'products.name', 'products.product_code', 'products.online_code', 'products.category_id', 'products.brand_id', 'products.is_active')
            ->selectSub(
                ProductEvent::selectRaw('COUNT(*)')
                    ->whereColumn('product_events.product_id', 'products.id')
                    ->where('product_events.event_type', 'view')
                    ->whereBetween('product_events.created_at', [$fromTs, $toTs]),
                'views_count'
            )
            ->selectSub(
                ProductEvent::selectRaw('COUNT(*)')
                    ->whereColumn('product_events.product_id', 'products.id')
                    ->where('product_events.event_type', 'cart_add')
                    ->whereBetween('product_events.created_at', [$fromTs, $toTs]),
                'cart_adds_count'
            )
            ->selectSub(
                OrderItem::query()
                    ->join('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
                    ->join('orders', 'order_items.order_id', '=', 'orders.id')
                    ->whereColumn('product_skus.product_id', 'products.id')
                    ->where('orders.status', 'completed')
                    ->whereBetween('orders.completed_at', [$fromTs, $toTs])
                    ->selectRaw('COALESCE(SUM(order_items.quantity), 0)'),
                'sold_qty'
            )
            ->selectSub(
                OrderItem::query()
                    ->join('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
                    ->join('orders', 'order_items.order_id', '=', 'orders.id')
                    ->whereColumn('product_skus.product_id', 'products.id')
                    ->where('orders.status', 'completed')
                    ->whereBetween('orders.completed_at', [$fromTs, $toTs])
                    ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.price_at_purchase), 0)'),
                'revenue'
            )
            ->selectSub(
                ProductReview::selectRaw('COALESCE(AVG(rating), 0)')
                    ->whereColumn('product_reviews.product_id', 'products.id')
                    ->where('product_reviews.is_approved', true),
                'avg_rating'
            )
            ->selectSub(
                ProductReview::selectRaw('COUNT(*)')
                    ->whereColumn('product_reviews.product_id', 'products.id')
                    ->where('product_reviews.is_approved', true),
                'reviews_count'
            );

        // Filter kategori & brand & pencarian
        if (!empty($categoryId)) {
            $query->where('products.category_id', $categoryId);
        }
        if (!empty($brandId)) {
            $query->where('products.brand_id', $brandId);
        }
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                  ->orWhere('products.product_code', 'like', "%{$search}%")
                  ->orWhere('products.online_code', 'like', "%{$search}%");
            });
        }

        // 3. Highlight Top Lists (Berdasarkan data yang ada)
        $allProducts = (clone $query)->get();

        // Hitung cart rate untuk sorting dan display
        $allProducts = $allProducts->map(function ($p) {
            $views = (int) $p->views_count;
            $cartAdds = (int) $p->cart_adds_count;
            $rate = $views > 0 ? round(($cartAdds / $views) * 100, 1) : 0;
            $p->cart_rate = $rate;
            $p->avg_rating = round((float) $p->avg_rating, 2);
            $p->reviews_count = (int) $p->reviews_count;
            $p->sold_qty = (int) $p->sold_qty;
            $p->revenue = (float) $p->revenue;
            return $p;
        });

        // Top 5 Paling Banyak Dilihat
        $topViewed = $allProducts->filter(fn ($p) => $p->views_count > 0)
            ->sortByDesc('views_count')
            ->take(5)
            ->values()
            ->map(fn ($p) => [
                'id'       => $p->id,
                'name'     => $p->name,
                'image'    => $p->primaryImage?->image_path ? '/storage/' . $p->primaryImage->image_path : null,
                'views'    => (int) $p->views_count,
                'cart_adds'=> (int) $p->cart_adds_count,
                'rating'   => $p->avg_rating,
            ]);

        // Top 5 Paling Banyak Masuk Keranjang
        $topCartAdds = $allProducts->filter(fn ($p) => $p->cart_adds_count > 0)
            ->sortByDesc('cart_adds_count')
            ->take(5)
            ->values()
            ->map(fn ($p) => [
                'id'       => $p->id,
                'name'     => $p->name,
                'image'    => $p->primaryImage?->image_path ? '/storage/' . $p->primaryImage->image_path : null,
                'views'    => (int) $p->views_count,
                'cart_adds'=> (int) $p->cart_adds_count,
                'rate'     => $p->cart_rate,
            ]);

        // Top 5 Rating Tertinggi (minimal 1 review)
        $topRated = $allProducts->filter(fn ($p) => $p->reviews_count > 0)
            ->sortByDesc('avg_rating')
            ->sortByDesc('reviews_count')
            ->take(5)
            ->values()
            ->map(fn ($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'image'         => $p->primaryImage?->image_path ? '/storage/' . $p->primaryImage->image_path : null,
                'avg_rating'    => $p->avg_rating,
                'reviews_count' => $p->reviews_count,
            ]);

        // Top 5 Rasio Konversi Keranjang (minimal 1 view)
        $topConversion = $allProducts->filter(fn ($p) => $p->views_count > 0 && $p->cart_adds_count > 0)
            ->sortByDesc('cart_rate')
            ->take(5)
            ->values()
            ->map(fn ($p) => [
                'id'        => $p->id,
                'name'      => $p->name,
                'image'     => $p->primaryImage?->image_path ? '/storage/' . $p->primaryImage->image_path : null,
                'cart_rate' => $p->cart_rate,
                'views'     => (int) $p->views_count,
                'cart_adds' => (int) $p->cart_adds_count,
            ]);

        // 4. Sorting untuk Tabel
        if ($sortBy === 'cart_rate') {
            $sorted = $sortDir === 'asc'
                ? $allProducts->sortBy('cart_rate')
                : $allProducts->sortByDesc('cart_rate');
        } elseif ($sortBy === 'cart_adds') {
            $sorted = $sortDir === 'asc'
                ? $allProducts->sortBy('cart_adds_count')
                : $allProducts->sortByDesc('cart_adds_count');
        } elseif ($sortBy === 'sold_qty') {
            $sorted = $sortDir === 'asc'
                ? $allProducts->sortBy('sold_qty')
                : $allProducts->sortByDesc('sold_qty');
        } elseif ($sortBy === 'revenue') {
            $sorted = $sortDir === 'asc'
                ? $allProducts->sortBy('revenue')
                : $allProducts->sortByDesc('revenue');
        } elseif ($sortBy === 'rating') {
            $sorted = $sortDir === 'asc'
                ? $allProducts->sortBy('avg_rating')
                : $allProducts->sortByDesc('avg_rating');
        } elseif ($sortBy === 'name') {
            $sorted = $sortDir === 'asc'
                ? $allProducts->sortBy('name')
                : $allProducts->sortByDesc('name');
        } else {
            // Default views
            $sorted = $sortDir === 'asc'
                ? $allProducts->sortBy('views_count')
                : $allProducts->sortByDesc('views_count');
        }

        // 5. Pagination Manual dari Koleksi Terurut
        $perPage = 25;
        $page = (int) ($rawFilters['page'] ?? 1);
        $offset = ($page - 1) * $perPage;
        $pagedItems = $sorted->slice($offset, $perPage)->values();

        $transformedItems = $pagedItems->map(fn ($p) => [
            'id'            => $p->id,
            'name'          => $p->name,
            'product_code'  => $p->product_code,
            'online_code'   => $p->online_code,
            'category_name' => $p->category?->name ?? 'Tanpa Kategori',
            'brand_name'    => $p->brand?->name ?? 'Tanpa Brand',
            'image'         => $p->primaryImage?->image_path ? '/storage/' . $p->primaryImage->image_path : null,
            'views'         => (int) $p->views_count,
            'cart_adds'     => (int) $p->cart_adds_count,
            'cart_rate'     => $p->cart_rate,
            'sold_qty'      => (int) $p->sold_qty,
            'revenue'       => (float) $p->revenue,
            'avg_rating'    => $p->avg_rating,
            'reviews_count' => (int) $p->reviews_count,
        ]);

        $paginator = new LengthAwarePaginator(
            $transformedItems,
            $sorted->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return [
            'paginator' => $paginator,
            'summary'   => [
                'total_views'         => $totalViews,
                'total_cart_adds'     => $totalCartAdds,
                'cart_conversion_rate'=> $overallCartRate,
                'total_sold_qty'      => $totalSoldQty,
                'total_revenue'       => $totalRevenue,
                'avg_store_rating'    => $avgStoreRating,
                'total_store_reviews' => $totalStoreReviews,
                'period_label'        => $dateRange['preset_label'],
            ],
            'highlights' => [
                'top_viewed'     => $topViewed,
                'top_cart_adds'  => $topCartAdds,
                'top_rated'      => $topRated,
                'top_conversion' => $topConversion,
            ],
            'filters' => array_merge($rawFilters, [
                'preset'    => $dateRange['preset'],
                'date_from' => $dateRange['date_from'],
                'date_to'   => $dateRange['date_to'],
                'sort_by'   => $sortBy,
                'sort_dir'  => $sortDir,
            ]),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands'     => Brand::orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * Data baris untuk ekspor file Excel/CSV.
     */
    public function getExportData(array $rawFilters): array
    {
        $data = $this->getAnalytics($rawFilters);
        $paginator = $data['paginator'];

        // Ambil semua data tanpa pagination untuk diekspor
        $dateRange = $this->resolveDateRange($rawFilters);
        $dateFrom  = $dateRange['date_from'];
        $dateTo    = $dateRange['date_to'];
        $fromTs    = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $toTs      = Carbon::parse($dateTo)->endOfDay()->toDateTimeString();

        $query = Product::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->select('products.id', 'products.name', 'products.product_code', 'products.online_code', 'products.category_id', 'products.brand_id')
            ->selectSub(
                ProductEvent::selectRaw('COUNT(*)')
                    ->whereColumn('product_events.product_id', 'products.id')
                    ->where('product_events.event_type', 'view')
                    ->whereBetween('product_events.created_at', [$fromTs, $toTs]),
                'views_count'
            )
            ->selectSub(
                ProductEvent::selectRaw('COUNT(*)')
                    ->whereColumn('product_events.product_id', 'products.id')
                    ->where('product_events.event_type', 'cart_add')
                    ->whereBetween('product_events.created_at', [$fromTs, $toTs]),
                'cart_adds_count'
            )
            ->selectSub(
                OrderItem::query()
                    ->join('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
                    ->join('orders', 'order_items.order_id', '=', 'orders.id')
                    ->whereColumn('product_skus.product_id', 'products.id')
                    ->where('orders.status', 'completed')
                    ->whereBetween('orders.completed_at', [$fromTs, $toTs])
                    ->selectRaw('COALESCE(SUM(order_items.quantity), 0)'),
                'sold_qty'
            )
            ->selectSub(
                OrderItem::query()
                    ->join('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
                    ->join('orders', 'order_items.order_id', '=', 'orders.id')
                    ->whereColumn('product_skus.product_id', 'products.id')
                    ->where('orders.status', 'completed')
                    ->whereBetween('orders.completed_at', [$fromTs, $toTs])
                    ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.price_at_purchase), 0)'),
                'revenue'
            )
            ->selectSub(
                ProductReview::selectRaw('COALESCE(AVG(rating), 0)')
                    ->whereColumn('product_reviews.product_id', 'products.id')
                    ->where('product_reviews.is_approved', true),
                'avg_rating'
            )
            ->selectSub(
                ProductReview::selectRaw('COUNT(*)')
                    ->whereColumn('product_reviews.product_id', 'products.id')
                    ->where('product_reviews.is_approved', true),
                'reviews_count'
            );

        if (!empty($rawFilters['category_id'])) {
            $query->where('products.category_id', $rawFilters['category_id']);
        }
        if (!empty($rawFilters['brand_id'])) {
            $query->where('products.brand_id', $rawFilters['brand_id']);
        }
        if (!empty($rawFilters['search'])) {
            $search = $rawFilters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                  ->orWhere('products.product_code', 'like', "%{$search}%")
                  ->orWhere('products.online_code', 'like', "%{$search}%");
            });
        }

        $headings = [
            'Nama Produk',
            'Kode Produk',
            'Kategori',
            'Brand',
            'Total Dilihat',
            'Masuk Keranjang',
            'Rasio Keranjang (%)',
            'Unit Terjual',
            'Total Pendapatan (IDR)',
            'Rating Rata-rata',
            'Jumlah Ulasan',
        ];

        $items = $query->orderByDesc('views_count')->get();

        $rows = $items->map(function ($p) {
            $views = (int) $p->views_count;
            $cartAdds = (int) $p->cart_adds_count;
            $rate = $views > 0 ? round(($cartAdds / $views) * 100, 1) : 0;

            return [
                $p->name,
                $p->product_code ?? $p->online_code ?? '-',
                $p->category?->name ?? '-',
                $p->brand?->name ?? '-',
                $views,
                $cartAdds,
                $rate . '%',
                (int) $p->sold_qty,
                (float) $p->revenue,
                round((float) $p->avg_rating, 2),
                (int) $p->reviews_count,
            ];
        })->toArray();

        return [$headings, $rows];
    }
}
