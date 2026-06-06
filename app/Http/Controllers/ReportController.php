<?php

namespace App\Http\Controllers;

use App\Exports\GenericExport;
use App\Models\JobApplication;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\ProductSku;
use App\Models\User;
use App\Models\UserPoint;
use App\Models\VoucherUsage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:laporan-orders',       only: ['orders', 'exportOrders']),
            new Middleware('can:laporan-products',     only: ['products', 'exportProducts']),
            new Middleware('can:laporan-vouchers',     only: ['vouchers', 'exportVouchers']),
            new Middleware('can:laporan-points',       only: ['points', 'exportPoints']),
            new Middleware('can:laporan-sales',        only: ['sales', 'exportSales']),
            new Middleware('can:laporan-stock',        only: ['stock', 'exportStock']),
            new Middleware('can:laporan-applications', only: ['applications', 'exportApplications']),
            new Middleware('can:laporan-reviews',      only: ['reviews', 'exportReviews']),
        ];
    }

    // ── 1. Laporan Pesanan ─────────────────────────────────────────────

    public function orders(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'status', 'payment_method', 'courier', 'sales_id']);

        $orders = Order::query()
            ->with('user:id,name,email')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['status'] ?? null,    fn ($q, $v) => $q->where('status', $v))
            ->when($filters['payment_method'] ?? null, fn ($q, $v) => $q->where('payment_method', $v))
            ->when($filters['courier'] ?? null,   fn ($q, $v) => $q->where('courier', $v))
            ->when($filters['sales_id'] ?? null,  fn ($q, $v) => $q->where('sales_id', $v))
            ->latest()
            ->get()
            ->map(fn ($o) => [
                'id'                  => $o->id,
                'order_number'        => $o->order_number,
                'customer'            => $o->user?->name ?? $o->guest_email ?? $o->receiver_name ?? '-',
                'status'              => $o->status,
                'status_label'        => $o->status_label,
                'payment_method'      => $o->payment_method,
                'courier'             => $o->courier,
                'courier_service'     => $o->courier_service,
                'total_product_price' => (float) $o->total_product_price,
                'shipping_cost'       => (float) $o->shipping_cost,
                'voucher_discount'    => (float) $o->voucher_discount + (float) $o->shipping_voucher_discount,
                'tax_amount'          => (float) $o->tax_amount,
                'grand_total'         => (float) $o->grand_total,
                'created_at'          => $o->created_at->format('Y-m-d H:i'),
                'completed_at'        => $o->completed_at?->format('Y-m-d H:i'),
            ]);

        $summary = [
            'total_orders'    => $orders->count(),
            'total_revenue'   => $orders->where('status', 'completed')->sum('grand_total'),
            'avg_order_value' => $orders->where('status', 'completed')->avg('grand_total') ?? 0,
            'total_cancelled' => $orders->where('status', 'cancelled')->count(),
        ];

        return Inertia::render('reports/Orders', [
            'orders'    => $orders,
            'summary'   => $summary,
            'filters'   => $filters,
            'salesList' => User::role('sales')->get(['id', 'name']),
            'statuses'  => Order::STATUSES,
        ]);
    }

    public function exportOrders(Request $request)
    {
        $filters = $request->only(['date_from', 'date_to', 'status', 'payment_method', 'courier', 'sales_id']);
        $format  = $request->query('format', 'csv');

        $orders = Order::query()
            ->with('user:id,name,email')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['status'] ?? null,    fn ($q, $v) => $q->where('status', $v))
            ->when($filters['payment_method'] ?? null, fn ($q, $v) => $q->where('payment_method', $v))
            ->when($filters['courier'] ?? null,   fn ($q, $v) => $q->where('courier', $v))
            ->when($filters['sales_id'] ?? null,  fn ($q, $v) => $q->where('sales_id', $v))
            ->latest()->get();

        $headings = ['No. Order', 'Pelanggan', 'Status', 'Metode Bayar', 'Kurir', 'Subtotal', 'Ongkir', 'Diskon Voucher', 'Pajak', 'Grand Total', 'Tanggal Dibuat', 'Tanggal Selesai'];

        $rows = $orders->map(fn ($o) => [
            $o->order_number,
            $o->user?->name ?? $o->guest_email ?? $o->receiver_name ?? '-',
            $o->status_label,
            $o->payment_method,
            $o->courier,
            (float) $o->total_product_price,
            (float) $o->shipping_cost,
            (float) $o->voucher_discount + (float) $o->shipping_voucher_discount,
            (float) $o->tax_amount,
            (float) $o->grand_total,
            $o->created_at->format('Y-m-d H:i'),
            $o->completed_at?->format('Y-m-d H:i'),
        ])->toArray();

        return $this->download('laporan-pesanan', $headings, $rows, $format);
    }

    // ── 2. Laporan Produk Terlaris ─────────────────────────────────────

    public function products(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'category_id', 'brand_id']);

        $data = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
            ->join('products', 'product_skus.product_id', '=', 'products.id')
            ->where('orders.status', 'completed')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('orders.completed_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('orders.completed_at', '<=', $v))
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('products.category_id', $v))
            ->when($filters['brand_id'] ?? null,    fn ($q, $v) => $q->where('products.brand_id', $v))
            ->select(
                'order_items.product_name', 'order_items.sku_code',
                DB::raw('SUM(order_items.quantity) as qty_sold'),
                DB::raw('SUM(order_items.quantity * order_items.price_at_purchase) as revenue'),
                DB::raw('AVG(order_items.price_at_purchase) as avg_price'),
                DB::raw('COUNT(DISTINCT orders.id) as order_count')
            )
            ->groupBy('order_items.product_name', 'order_items.sku_code')
            ->orderByDesc('qty_sold')
            ->get();

        return Inertia::render('reports/Products', [
            'rows'    => $data,
            'summary' => [
                'total_sku'     => $data->count(),
                'total_qty'     => $data->sum('qty_sold'),
                'total_revenue' => $data->sum('revenue'),
                'top_product'   => $data->first()?->product_name ?? '-',
            ],
            'filters' => $filters,
        ]);
    }

    public function exportProducts(Request $request)
    {
        $filters = $request->only(['date_from', 'date_to', 'category_id', 'brand_id']);
        $format  = $request->query('format', 'csv');

        $rows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
            ->join('products', 'product_skus.product_id', '=', 'products.id')
            ->where('orders.status', 'completed')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('orders.completed_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('orders.completed_at', '<=', $v))
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('products.category_id', $v))
            ->when($filters['brand_id'] ?? null,    fn ($q, $v) => $q->where('products.brand_id', $v))
            ->select(
                'order_items.product_name', 'order_items.sku_code',
                DB::raw('SUM(order_items.quantity) as qty_sold'),
                DB::raw('SUM(order_items.quantity * order_items.price_at_purchase) as revenue'),
                DB::raw('AVG(order_items.price_at_purchase) as avg_price')
            )
            ->groupBy('order_items.product_name', 'order_items.sku_code')
            ->orderByDesc('qty_sold')
            ->get();

        $headings = ['Produk', 'SKU Code', 'Qty Terjual', 'Total Revenue', 'Harga Rata-rata'];
        $data     = $rows->map(fn ($r) => [$r->product_name, $r->sku_code, $r->qty_sold, (float) $r->revenue, round((float) $r->avg_price, 2)])->toArray();

        return $this->download('laporan-produk-terlaris', $headings, $data, $format);
    }

    // ── 3. Laporan Voucher ─────────────────────────────────────────────

    public function vouchers(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'type', 'discount_type']);

        $rows = VoucherUsage::query()
            ->join('vouchers', 'voucher_usages.voucher_id', '=', 'vouchers.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '<=', $v))
            ->when($filters['type'] ?? null,          fn ($q, $v) => $q->where('vouchers.type', $v))
            ->when($filters['discount_type'] ?? null, fn ($q, $v) => $q->where('vouchers.discount_type', $v))
            ->select(
                'vouchers.code', 'vouchers.name', 'vouchers.type', 'vouchers.discount_type',
                'vouchers.discount_value', 'vouchers.quota', 'vouchers.used_count',
                DB::raw('COUNT(voucher_usages.id) as usage_count'),
                DB::raw('SUM(voucher_usages.discount_applied) as total_discount'),
                DB::raw('AVG(voucher_usages.discount_applied) as avg_discount')
            )
            ->groupBy('vouchers.id', 'vouchers.code', 'vouchers.name', 'vouchers.type',
                      'vouchers.discount_type', 'vouchers.discount_value', 'vouchers.quota', 'vouchers.used_count')
            ->orderByDesc('usage_count')
            ->get();

        return Inertia::render('reports/Vouchers', [
            'rows'    => $rows,
            'summary' => [
                'total_usages'    => $rows->sum('usage_count'),
                'total_discount'  => $rows->sum('total_discount'),
                'unique_vouchers' => $rows->count(),
                'most_used'       => $rows->first()?->code ?? '-',
            ],
            'filters' => $filters,
        ]);
    }

    public function exportVouchers(Request $request)
    {
        $filters = $request->only(['date_from', 'date_to', 'type', 'discount_type']);
        $format  = $request->query('format', 'csv');

        $rows = VoucherUsage::query()
            ->join('vouchers', 'voucher_usages.voucher_id', '=', 'vouchers.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '<=', $v))
            ->when($filters['type'] ?? null,      fn ($q, $v) => $q->where('vouchers.type', $v))
            ->when($filters['discount_type'] ?? null, fn ($q, $v) => $q->where('vouchers.discount_type', $v))
            ->select(
                'vouchers.code', 'vouchers.name', 'vouchers.type', 'vouchers.discount_type',
                DB::raw('COUNT(voucher_usages.id) as usage_count'),
                DB::raw('SUM(voucher_usages.discount_applied) as total_discount'),
                DB::raw('AVG(voucher_usages.discount_applied) as avg_discount')
            )
            ->groupBy('vouchers.id', 'vouchers.code', 'vouchers.name', 'vouchers.type', 'vouchers.discount_type')
            ->orderByDesc('usage_count')
            ->get();

        $headings = ['Kode Voucher', 'Nama', 'Jenis', 'Tipe Diskon', 'Total Penggunaan', 'Total Diskon', 'Rata-rata Diskon'];
        $data     = $rows->map(fn ($r) => [$r->code, $r->name, $r->type, $r->discount_type, $r->usage_count, (float) $r->total_discount, round((float) $r->avg_discount, 2)])->toArray();

        return $this->download('laporan-voucher', $headings, $data, $format);
    }

    // ── 4. Laporan Poin Pelanggan ──────────────────────────────────────

    public function points(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'type']);

        $rows = UserPoint::query()
            ->join('users', 'user_points.user_id', '=', 'users.id')
            ->leftJoin('orders', 'user_points.order_id', '=', 'orders.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('user_points.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('user_points.created_at', '<=', $v))
            ->when($filters['type'] ?? null,      fn ($q, $v) => $q->where('user_points.type', $v))
            ->select('users.name as customer', 'users.email', 'user_points.type', 'user_points.points',
                     'orders.order_number', 'user_points.note', 'user_points.created_at')
            ->orderByDesc('user_points.created_at')
            ->get()
            ->map(fn ($r) => array_merge($r->toArray(), [
                'created_at' => \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i'),
            ]));

        $earnTotal   = UserPoint::where('points', '>', 0)->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))->sum('points');
        $redeemTotal = UserPoint::where('points', '<', 0)->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))->sum('points');

        return Inertia::render('reports/Points', [
            'rows'    => $rows,
            'summary' => [
                'total_earn'    => (int) $earnTotal,
                'total_redeem'  => (int) abs($redeemTotal),
                'net_points'    => (int) ($earnTotal + $redeemTotal),
                'total_records' => $rows->count(),
            ],
            'filters' => $filters,
        ]);
    }

    public function exportPoints(Request $request)
    {
        $filters = $request->only(['date_from', 'date_to', 'type']);
        $format  = $request->query('format', 'csv');

        $rows = UserPoint::query()
            ->join('users', 'user_points.user_id', '=', 'users.id')
            ->leftJoin('orders', 'user_points.order_id', '=', 'orders.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('user_points.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('user_points.created_at', '<=', $v))
            ->when($filters['type'] ?? null,      fn ($q, $v) => $q->where('user_points.type', $v))
            ->select('users.name', 'users.email', 'user_points.type', 'user_points.points',
                     'orders.order_number', 'user_points.note', 'user_points.created_at')
            ->orderByDesc('user_points.created_at')
            ->get();

        $headings = ['Pelanggan', 'Email', 'Jenis', 'Poin', 'No. Order', 'Catatan', 'Tanggal'];
        $data     = $rows->map(fn ($r) => [$r->name, $r->email, $r->type, $r->points, $r->order_number, $r->note, $r->created_at])->toArray();

        return $this->download('laporan-poin-pelanggan', $headings, $data, $format);
    }

    // ── 5. Laporan Performa Sales ──────────────────────────────────────

    public function sales(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'sales_id']);

        $rows = Order::query()
            ->join('users', 'orders.sales_id', '=', 'users.id')
            ->whereNotNull('orders.sales_id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('orders.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('orders.created_at', '<=', $v))
            ->when($filters['sales_id'] ?? null,  fn ($q, $v) => $q->where('orders.sales_id', $v))
            ->select(
                'users.id as sales_id', 'users.name as sales_name', 'users.email as sales_email',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw("SUM(CASE WHEN orders.status = 'completed' THEN 1 ELSE 0 END) as completed_orders"),
                DB::raw("SUM(CASE WHEN orders.status = 'completed' THEN orders.grand_total ELSE 0 END) as revenue"),
                DB::raw("AVG(CASE WHEN orders.status = 'completed' THEN orders.grand_total ELSE NULL END) as avg_order_value")
            )
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('revenue')
            ->get();

        return Inertia::render('reports/Sales', [
            'rows'      => $rows,
            'summary'   => [
                'total_sales_agents' => $rows->count(),
                'total_orders'       => $rows->sum('total_orders'),
                'total_revenue'      => $rows->sum('revenue'),
                'top_sales'          => $rows->first()?->sales_name ?? '-',
            ],
            'filters'   => $filters,
            'salesList' => User::role('sales')->get(['id', 'name']),
        ]);
    }

    public function exportSales(Request $request)
    {
        $filters = $request->only(['date_from', 'date_to', 'sales_id']);
        $format  = $request->query('format', 'csv');

        $rows = Order::query()
            ->join('users', 'orders.sales_id', '=', 'users.id')
            ->whereNotNull('orders.sales_id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('orders.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('orders.created_at', '<=', $v))
            ->when($filters['sales_id'] ?? null,  fn ($q, $v) => $q->where('orders.sales_id', $v))
            ->select(
                'users.name', 'users.email',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw("SUM(CASE WHEN orders.status = 'completed' THEN 1 ELSE 0 END) as completed_orders"),
                DB::raw("SUM(CASE WHEN orders.status = 'completed' THEN orders.grand_total ELSE 0 END) as revenue")
            )
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('revenue')
            ->get();

        $headings = ['Nama Sales', 'Email', 'Total Order', 'Order Selesai', 'Revenue'];
        $data     = $rows->map(fn ($r) => [$r->name, $r->email, $r->total_orders, $r->completed_orders, (float) $r->revenue])->toArray();

        return $this->download('laporan-performa-sales', $headings, $data, $format);
    }

    // ── 6. Laporan Stok Produk ─────────────────────────────────────────

    public function stock(Request $request): Response
    {
        $filters   = $request->only(['category_id', 'brand_id', 'low_stock_threshold']);
        $threshold = (int) ($filters['low_stock_threshold'] ?? 5);

        $rows = ProductSku::query()
            ->join('products', 'product_skus.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->where('products.is_active', true)
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('products.category_id', $v))
            ->when($filters['brand_id'] ?? null,    fn ($q, $v) => $q->where('products.brand_id', $v))
            ->select(
                'products.id as product_id', 'products.name as product_name',
                'product_skus.id as sku_id', 'product_skus.sku_code',
                'categories.name as category', 'brands.name as brand',
                'product_skus.stock', 'product_skus.price', 'product_skus.cost_price',
                DB::raw('(product_skus.stock * product_skus.cost_price) as stock_value')
            )
            ->orderBy('product_skus.stock')
            ->get()
            ->map(fn ($r) => array_merge($r->toArray(), [
                'stock_status' => $r->stock <= 0 ? 'habis' : ($r->stock <= $threshold ? 'rendah' : 'normal'),
            ]));

        return Inertia::render('reports/Stock', [
            'rows'       => $rows,
            'summary'    => [
                'total_sku'         => $rows->count(),
                'total_stock_value' => $rows->sum('stock_value'),
                'low_stock_count'   => $rows->where('stock_status', 'rendah')->count(),
                'out_of_stock'      => $rows->where('stock_status', 'habis')->count(),
            ],
            'filters'    => array_merge($filters, ['low_stock_threshold' => $threshold]),
            'categories' => DB::table('categories')->where('is_active', true)->get(['id', 'name']),
            'brands'     => DB::table('brands')->where('is_active', true)->get(['id', 'name']),
        ]);
    }

    public function exportStock(Request $request)
    {
        $filters   = $request->only(['category_id', 'brand_id', 'low_stock_threshold']);
        $threshold = (int) ($filters['low_stock_threshold'] ?? 5);
        $format    = $request->query('format', 'csv');

        $rows = ProductSku::query()
            ->join('products', 'product_skus.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->where('products.is_active', true)
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('products.category_id', $v))
            ->when($filters['brand_id'] ?? null,    fn ($q, $v) => $q->where('products.brand_id', $v))
            ->select('products.name', 'product_skus.sku_code', 'categories.name as category',
                     'brands.name as brand', 'product_skus.stock', 'product_skus.price', 'product_skus.cost_price',
                     DB::raw('(product_skus.stock * product_skus.cost_price) as stock_value'))
            ->orderBy('product_skus.stock')
            ->get();

        $headings = ['Produk', 'SKU Code', 'Kategori', 'Brand', 'Stok', 'Harga Jual', 'Harga Modal', 'Nilai Stok', 'Status'];
        $data     = $rows->map(fn ($r) => [
            $r->name, $r->sku_code, $r->category, $r->brand, $r->stock,
            (float) $r->price, (float) $r->cost_price, (float) $r->stock_value,
            $r->stock <= 0 ? 'Habis' : ($r->stock <= $threshold ? 'Rendah' : 'Normal'),
        ])->toArray();

        return $this->download('laporan-stok-produk', $headings, $data, $format);
    }

    // ── 7. Laporan Lamaran Kerja ───────────────────────────────────────

    public function applications(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'status', 'job_posting_id']);

        $rows = JobApplication::query()
            ->join('job_postings', 'job_applications.job_posting_id', '=', 'job_postings.id')
            ->leftJoin('job_categories', 'job_postings.job_category_id', '=', 'job_categories.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('job_applications.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('job_applications.created_at', '<=', $v))
            ->when($filters['status'] ?? null,    fn ($q, $v) => $q->where('job_applications.status', $v))
            ->when($filters['job_posting_id'] ?? null, fn ($q, $v) => $q->where('job_applications.job_posting_id', $v))
            ->select('job_applications.id', 'job_applications.name', 'job_applications.email',
                     'job_applications.phone', 'job_postings.title as position',
                     'job_categories.name as category', 'job_applications.status', 'job_applications.created_at')
            ->orderByDesc('job_applications.created_at')
            ->get()
            ->map(fn ($r) => array_merge($r->toArray(), [
                'created_at' => \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i'),
            ]));

        $statusCounts = $rows->groupBy('status')->map->count();

        return Inertia::render('reports/Applications', [
            'rows'        => $rows,
            'summary'     => [
                'total'         => $rows->count(),
                'status_counts' => $statusCounts,
                'top_position'  => $rows->groupBy('position')->map->count()->sortDesc()->keys()->first() ?? '-',
            ],
            'filters'     => $filters,
            'jobPostings' => DB::table('job_postings')->where('is_active', true)->get(['id', 'title']),
        ]);
    }

    public function exportApplications(Request $request)
    {
        $filters = $request->only(['date_from', 'date_to', 'status', 'job_posting_id']);
        $format  = $request->query('format', 'csv');

        $rows = JobApplication::query()
            ->join('job_postings', 'job_applications.job_posting_id', '=', 'job_postings.id')
            ->leftJoin('job_categories', 'job_postings.job_category_id', '=', 'job_categories.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('job_applications.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('job_applications.created_at', '<=', $v))
            ->when($filters['status'] ?? null,    fn ($q, $v) => $q->where('job_applications.status', $v))
            ->when($filters['job_posting_id'] ?? null, fn ($q, $v) => $q->where('job_applications.job_posting_id', $v))
            ->select('job_applications.name', 'job_applications.email', 'job_applications.phone',
                     'job_postings.title as position', 'job_categories.name as category',
                     'job_applications.status', 'job_applications.created_at')
            ->orderByDesc('job_applications.created_at')
            ->get();

        $headings = ['Nama', 'Email', 'Telepon', 'Posisi', 'Kategori', 'Status', 'Tanggal Daftar'];
        $data     = $rows->map(fn ($r) => [$r->name, $r->email, $r->phone, $r->position, $r->category, $r->status, $r->created_at])->toArray();

        return $this->download('laporan-lamaran-kerja', $headings, $data, $format);
    }

    // ── 8. Laporan Ulasan Produk ───────────────────────────────────────

    public function reviews(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'rating', 'product_id']);

        $rows = ProductReview::query()
            ->join('products', 'product_reviews.product_id', '=', 'products.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('product_reviews.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('product_reviews.created_at', '<=', $v))
            ->when($filters['rating'] ?? null,    fn ($q, $v) => $q->where('product_reviews.rating', $v))
            ->when($filters['product_id'] ?? null, fn ($q, $v) => $q->where('product_reviews.product_id', $v))
            ->select('products.id as product_id', 'products.name as product_name',
                     'product_reviews.id', 'product_reviews.name as reviewer', 'product_reviews.email',
                     'product_reviews.rating', 'product_reviews.body',
                     'product_reviews.is_approved', 'product_reviews.created_at')
            ->orderByDesc('product_reviews.created_at')
            ->get()
            ->map(fn ($r) => array_merge($r->toArray(), [
                'created_at' => \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i'),
            ]));

        $ratingDist = $rows->groupBy('rating')->map->count();

        return Inertia::render('reports/Reviews', [
            'rows'     => $rows,
            'summary'  => [
                'total'       => $rows->count(),
                'avg_rating'  => round($rows->avg('rating') ?? 0, 2),
                'approved'    => $rows->where('is_approved', true)->count(),
                'rating_dist' => $ratingDist,
            ],
            'filters'  => $filters,
            'products' => DB::table('products')->where('is_active', true)->get(['id', 'name']),
        ]);
    }

    public function exportReviews(Request $request)
    {
        $filters = $request->only(['date_from', 'date_to', 'rating', 'product_id']);
        $format  = $request->query('format', 'csv');

        $rows = ProductReview::query()
            ->join('products', 'product_reviews.product_id', '=', 'products.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('product_reviews.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('product_reviews.created_at', '<=', $v))
            ->when($filters['rating'] ?? null,    fn ($q, $v) => $q->where('product_reviews.rating', $v))
            ->when($filters['product_id'] ?? null, fn ($q, $v) => $q->where('product_reviews.product_id', $v))
            ->select('products.name as product_name', 'product_reviews.name as reviewer',
                     'product_reviews.email', 'product_reviews.rating', 'product_reviews.body',
                     'product_reviews.is_approved', 'product_reviews.created_at')
            ->orderByDesc('product_reviews.created_at')
            ->get();

        $headings = ['Produk', 'Pengulas', 'Email', 'Rating', 'Ulasan', 'Disetujui', 'Tanggal'];
        $data     = $rows->map(fn ($r) => [$r->product_name, $r->reviewer, $r->email, $r->rating, $r->body, $r->is_approved ? 'Ya' : 'Tidak', $r->created_at])->toArray();

        return $this->download('laporan-ulasan-produk', $headings, $data, $format);
    }

    // ── Helpers ────────────────────────────────────────────────────────

    private function download(string $name, array $headings, array $rows, string $format)
    {
        if ($format === 'excel') {
            return Excel::download(new GenericExport($rows, $headings), $name . '.xlsx');
        }

        return response()->streamDownload(function () use ($headings, $rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, $headings);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
