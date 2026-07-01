<?php

namespace App\Http\Controllers\Finance;

use App\Exports\GenericExport;
use App\Http\Controllers\Controller;
use App\Models\AffiliateCommission;
use App\Models\AffiliateWithdrawal;
use App\Models\ClipperSubmission;
use App\Models\Order;
use App\Models\VoucherUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Inertia\Inertia;
use Inertia\Response;

class FinanceReportController extends Controller
{
    // Dashboard role finance ('finance.report.*') pakai satu permission bundel ('laporan-keuangan'),
    // menu Laporan admin/superadmin ('reports.finance.*') pakai permission per-menu — lihat routes/web.php.
    // Map ini cuma dipakai export() karena satu route generik menangani semua tipe laporan.
    private const ADMIN_EXPORT_PERMISSIONS = [
        'discounts' => 'laporan-keuangan-diskon',
        'midtrans'  => 'laporan-keuangan-midtrans',
        'shipper'   => 'laporan-keuangan-shipper',
        'fee-toko'  => 'laporan-keuangan-fee-toko',
        'affiliate' => 'laporan-keuangan-affiliate',
        'clipper'   => 'laporan-keuangan-clipper',
    ];

    private function routeContext(): array
    {
        $fromFinanceDashboard = str_starts_with(request()->route()->getName(), 'finance.report.');

        return [
            'baseRoute'   => $fromFinanceDashboard ? 'finance.report' : 'reports.finance',
            'parentCrumb' => $fromFinanceDashboard
                ? ['title' => 'Keuangan', 'href' => route('finance.dashboard')]
                : ['title' => 'Laporan', 'href' => route('reports.orders')],
        ];
    }

    // ── 1. Voucher Claim ──────────────────────────────────────────────────────

    public function vouchers(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'type']);

        $base = fn () => VoucherUsage::query()
            ->join('vouchers', 'voucher_usages.voucher_id', '=', 'vouchers.id')
            ->leftJoin('orders', 'voucher_usages.order_id', '=', 'orders.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '<=', $v))
            ->when($filters['type'] ?? null,      fn ($q, $v) => $q->where('vouchers.type', $v));

        $summaryData = $base()
            ->select('vouchers.code', DB::raw('COUNT(*) as usage_count'), DB::raw('SUM(voucher_usages.discount_applied) as total_discount'))
            ->groupBy('vouchers.id', 'vouchers.code')
            ->get();

        $rows = $base()
            ->select(
                'vouchers.code', 'vouchers.name', 'vouchers.type', 'vouchers.discount_type', 'vouchers.discount_value',
                'orders.order_number', 'voucher_usages.discount_applied', 'voucher_usages.created_at'
            )
            ->orderByDesc('voucher_usages.created_at')
            ->paginate(50)
            ->appends($request->except('page'))
            ->through(fn ($r) => array_merge($r->toArray(), [
                'created_at' => \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i'),
            ]));

        return Inertia::render('finance/reports/Vouchers', [
            'rows'    => $rows,
            'summary' => [
                'total_usages'    => $summaryData->sum('usage_count'),
                'total_discount'  => (float) $summaryData->sum('total_discount'),
                'unique_vouchers' => $summaryData->count(),
            ],
            'filters' => $filters,
        ]);
    }

    // ── 2. Diskon Claim ───────────────────────────────────────────────────────

    public function discounts(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to']);

        $base = fn () => Order::whereRaw('(voucher_discount + COALESCE(shipping_voucher_discount,0)) > 0')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v));

        $summary = $base()->selectRaw(
            'COUNT(*) as total_orders,
             SUM(voucher_discount) as total_voucher_disc,
             SUM(COALESCE(shipping_voucher_discount,0)) as total_shipping_disc,
             SUM(voucher_discount + COALESCE(shipping_voucher_discount,0)) as total_discount'
        )->first();

        $rows = $base()
            ->with('user:id,name,email')
            ->select('id','order_number','voucher_code','voucher_discount','shipping_voucher_discount','grand_total','status','created_at')
            ->latest()
            ->paginate(50)
            ->appends($request->except('page'))
            ->through(fn ($o) => [
                'id'                       => $o->id,
                'order_number'             => $o->order_number,
                'voucher_code'             => $o->voucher_code,
                'voucher_discount'         => (float) $o->voucher_discount,
                'shipping_voucher_discount'=> (float) $o->shipping_voucher_discount,
                'total_discount'           => (float) $o->voucher_discount + (float) $o->shipping_voucher_discount,
                'grand_total'              => (float) $o->grand_total,
                'status'                   => $o->status,
                'created_at'               => $o->created_at->format('Y-m-d H:i'),
            ]);

        return Inertia::render('finance/reports/Discounts', [
            'rows'    => $rows,
            'summary' => [
                'total_orders'       => (int) ($summary->total_orders ?? 0),
                'total_voucher_disc' => (float) ($summary->total_voucher_disc ?? 0),
                'total_shipping_disc'=> (float) ($summary->total_shipping_disc ?? 0),
                'total_discount'     => (float) ($summary->total_discount ?? 0),
            ],
            'filters' => $filters,
            ...$this->routeContext(),
        ]);
    }

    // ── 3. Midtrans ───────────────────────────────────────────────────────────

    public function midtrans(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'payment_type']);

        $base = fn () => Order::where('payment_method', 'midtrans')
            ->when($filters['date_from'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,     fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['payment_type'] ?? null, fn ($q, $v) => $q->where('midtrans_payment_type', $v));

        $breakdown = $base()
            ->select('midtrans_payment_type', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(grand_total) as total'))
            ->groupBy('midtrans_payment_type')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'type'     => $r->midtrans_payment_type ?? '-',
                'tx_count' => (int) $r->tx_count,
                'total'    => (float) $r->total,
            ]);

        $summary = [
            'total_tx'       => $breakdown->sum('tx_count'),
            'total_revenue'  => $breakdown->sum('total'),
            'payment_types'  => $breakdown->pluck('type')->unique()->values(),
        ];

        $rows = $base()
            ->select('id','order_number','midtrans_payment_type','midtrans_transaction_id','grand_total','status','paid_at','created_at')
            ->latest()
            ->paginate(50)
            ->appends($request->except('page'))
            ->through(fn ($o) => [
                'id'                      => $o->id,
                'order_number'            => $o->order_number,
                'midtrans_payment_type'   => $o->midtrans_payment_type ?? '-',
                'midtrans_transaction_id' => $o->midtrans_transaction_id,
                'grand_total'             => (float) $o->grand_total,
                'status'                  => $o->status,
                'paid_at'                 => $o->paid_at?->format('Y-m-d H:i'),
                'created_at'              => $o->created_at->format('Y-m-d H:i'),
            ]);

        return Inertia::render('finance/reports/Midtrans', [
            'rows'      => $rows,
            'summary'   => $summary,
            'breakdown' => $breakdown,
            'filters'   => $filters,
            ...$this->routeContext(),
        ]);
    }

    // ── 4. Shipper ────────────────────────────────────────────────────────────

    public function shipper(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'courier']);

        $base = fn () => Order::whereNotNull('courier')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['courier'] ?? null,   fn ($q, $v) => $q->where('courier', $v));

        $breakdown = $base()
            ->select('courier', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(shipping_cost) as total_shipping'))
            ->groupBy('courier')
            ->orderByDesc('total_shipping')
            ->get()
            ->map(fn ($r) => [
                'courier'        => strtoupper($r->courier),
                'tx_count'       => (int) $r->tx_count,
                'total_shipping' => (float) $r->total_shipping,
            ]);

        $summary = [
            'total_shipments'  => $breakdown->sum('tx_count'),
            'total_shipping'   => $breakdown->sum('total_shipping'),
            'couriers'         => $breakdown->pluck('courier')->values(),
        ];

        $rows = $base()
            ->select('id','order_number','courier','courier_service','shipper_awb','shipping_cost','status','created_at')
            ->latest()
            ->paginate(50)
            ->appends($request->except('page'))
            ->through(fn ($o) => [
                'id'             => $o->id,
                'order_number'   => $o->order_number,
                'courier'        => strtoupper($o->courier),
                'courier_service'=> $o->courier_service,
                'shipper_awb'    => $o->shipper_awb,
                'shipping_cost'  => (float) $o->shipping_cost,
                'status'         => $o->status,
                'created_at'     => $o->created_at->format('Y-m-d H:i'),
            ]);

        return Inertia::render('finance/reports/Shipper', [
            'rows'      => $rows,
            'summary'   => $summary,
            'breakdown' => $breakdown,
            'filters'   => $filters,
            ...$this->routeContext(),
        ]);
    }

    // ── 5. Fee Toko (Pajak + Service Fee) ────────────────────────────────────

    public function feeToko(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to']);

        $base = fn () => Order::whereRaw('(tax_amount > 0 OR service_fee > 0)')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v));

        $summary = $base()->selectRaw(
            'COUNT(*) as total_orders,
             SUM(tax_amount) as total_tax,
             SUM(service_fee) as total_service_fee,
             SUM(tax_amount + service_fee) as total_fee,
             SUM(grand_total) as total_revenue'
        )->first();

        $monthly = Order::whereRaw('(tax_amount > 0 OR service_fee > 0)')
            ->whereYear('created_at', now()->year)
            ->selectRaw('MONTH(created_at) as month, SUM(tax_amount) as total_tax, SUM(service_fee) as total_service_fee, COUNT(*) as tx_count')
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn ($r) => [
                'month'             => (int) $r->month,
                'total_tax'         => (float) $r->total_tax,
                'total_service_fee' => (float) $r->total_service_fee,
                'tx_count'          => (int) $r->tx_count,
            ]);

        $rows = $base()
            ->select('id','order_number','tax_amount','service_fee','total_product_price','grand_total','status','created_at')
            ->latest()
            ->paginate(50)
            ->appends($request->except('page'))
            ->through(fn ($o) => [
                'id'                 => $o->id,
                'order_number'       => $o->order_number,
                'total_product_price'=> (float) $o->total_product_price,
                'tax_amount'         => (float) $o->tax_amount,
                'service_fee'        => (float) $o->service_fee,
                'total_fee'          => (float) $o->tax_amount + (float) $o->service_fee,
                'grand_total'        => (float) $o->grand_total,
                'status'             => $o->status,
                'created_at'         => $o->created_at->format('Y-m-d H:i'),
            ]);

        return Inertia::render('finance/reports/FeeToko', [
            'rows'    => $rows,
            'summary' => [
                'total_orders'      => (int) ($summary->total_orders ?? 0),
                'total_tax'         => (float) ($summary->total_tax ?? 0),
                'total_service_fee' => (float) ($summary->total_service_fee ?? 0),
                'total_fee'         => (float) ($summary->total_fee ?? 0),
                'total_revenue'     => (float) ($summary->total_revenue ?? 0),
            ],
            'monthly' => $monthly,
            'filters' => $filters,
            ...$this->routeContext(),
        ]);
    }

    // ── 6. Komisi Affiliate ───────────────────────────────────────────────────

    public function affiliate(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'status']);

        $baseComm = fn () => AffiliateCommission::query()
            ->join('affiliates', 'affiliate_commissions.affiliate_id', '=', 'affiliates.id')
            ->join('users', 'affiliates.user_id', '=', 'users.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('affiliate_commissions.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('affiliate_commissions.created_at', '<=', $v))
            ->when($filters['status'] ?? null,    fn ($q, $v) => $q->where('affiliate_commissions.status', $v));

        $baseWithdraw = fn () => AffiliateWithdrawal::query()
            ->join('affiliates', 'affiliate_withdrawals.affiliate_id', '=', 'affiliates.id')
            ->join('users', 'affiliates.user_id', '=', 'users.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('affiliate_withdrawals.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('affiliate_withdrawals.created_at', '<=', $v));

        $commSummary = $baseComm()->selectRaw(
            'COUNT(*) as total,
             SUM(affiliate_commissions.commission_amount) as total_amount,
             SUM(CASE WHEN affiliate_commissions.status="approved" THEN affiliate_commissions.commission_amount ELSE 0 END) as approved_amount'
        )->first();

        $withdrawSummary = $baseWithdraw()->selectRaw(
            'COUNT(*) as total,
             SUM(affiliate_withdrawals.amount) as total_amount,
             SUM(CASE WHEN affiliate_withdrawals.status="paid" THEN affiliate_withdrawals.amount ELSE 0 END) as paid_amount'
        )->first();

        $commRows = $baseComm()
            ->select(
                'affiliate_commissions.id', 'users.name as affiliate_name',
                'affiliate_commissions.order_total', 'affiliate_commissions.commission_rate',
                'affiliate_commissions.commission_amount', 'affiliate_commissions.status',
                'affiliate_commissions.created_at'
            )
            ->latest('affiliate_commissions.created_at')
            ->paginate(50)
            ->appends($request->except('page'))
            ->through(fn ($r) => [
                'id'               => $r->id,
                'affiliate_name'   => $r->affiliate_name,
                'order_total'      => (float) $r->order_total,
                'commission_rate'  => (float) $r->commission_rate,
                'commission_amount'=> (float) $r->commission_amount,
                'status'           => $r->status,
                'created_at'       => \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i'),
            ]);

        $withdrawRows = AffiliateWithdrawal::query()
            ->join('affiliates', 'affiliate_withdrawals.affiliate_id', '=', 'affiliates.id')
            ->join('users', 'affiliates.user_id', '=', 'users.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('affiliate_withdrawals.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('affiliate_withdrawals.created_at', '<=', $v))
            ->select(
                'affiliate_withdrawals.id', 'users.name as affiliate_name',
                'affiliate_withdrawals.amount', 'affiliate_withdrawals.bank_name',
                'affiliate_withdrawals.bank_account_number', 'affiliate_withdrawals.status',
                'affiliate_withdrawals.paid_at', 'affiliate_withdrawals.created_at'
            )
            ->latest('affiliate_withdrawals.created_at')
            ->limit(100)
            ->get()
            ->map(fn ($r) => [
                'id'                    => $r->id,
                'affiliate_name'        => $r->affiliate_name,
                'amount'                => (float) $r->amount,
                'bank_name'             => $r->bank_name,
                'bank_account_number'   => $r->bank_account_number,
                'status'                => $r->status,
                'paid_at'               => $r->paid_at?->format('Y-m-d H:i'),
                'created_at'            => \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i'),
            ]);

        return Inertia::render('finance/reports/Affiliate', [
            'commRows'       => $commRows,
            'withdrawRows'   => $withdrawRows,
            'commSummary'    => [
                'total'           => (int) ($commSummary->total ?? 0),
                'total_amount'    => (float) ($commSummary->total_amount ?? 0),
                'approved_amount' => (float) ($commSummary->approved_amount ?? 0),
            ],
            'withdrawSummary' => [
                'total'       => (int) ($withdrawSummary->total ?? 0),
                'total_amount'=> (float) ($withdrawSummary->total_amount ?? 0),
                'paid_amount' => (float) ($withdrawSummary->paid_amount ?? 0),
            ],
            'filters' => $filters,
            ...$this->routeContext(),
        ]);
    }

    // ── 7. Komisi Clipper ─────────────────────────────────────────────────────

    public function clipper(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'payment_status']);

        $base = fn () => ClipperSubmission::query()
            ->join('affiliates', 'clipper_submissions.affiliate_id', '=', 'affiliates.id')
            ->join('users', 'affiliates.user_id', '=', 'users.id')
            ->whereNotNull('clipper_submissions.payment_amount')
            ->when($filters['date_from'] ?? null,     fn ($q, $v) => $q->whereDate('clipper_submissions.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,       fn ($q, $v) => $q->whereDate('clipper_submissions.created_at', '<=', $v))
            ->when($filters['payment_status'] ?? null, fn ($q, $v) => $q->where('clipper_submissions.payment_status', $v));

        $summary = $base()->selectRaw(
            'COUNT(*) as total,
             SUM(clipper_submissions.view_count) as total_views,
             SUM(clipper_submissions.payment_amount) as total_payment,
             SUM(CASE WHEN clipper_submissions.payment_status="paid" THEN clipper_submissions.payment_amount ELSE 0 END) as paid_amount'
        )->first();

        $rows = $base()
            ->select(
                'clipper_submissions.id', 'users.name as affiliate_name',
                'clipper_submissions.platform', 'clipper_submissions.title',
                'clipper_submissions.view_count', 'clipper_submissions.rate_per_thousand',
                'clipper_submissions.payment_amount', 'clipper_submissions.payment_status',
                'clipper_submissions.status', 'clipper_submissions.created_at'
            )
            ->latest('clipper_submissions.created_at')
            ->paginate(50)
            ->appends($request->except('page'))
            ->through(fn ($r) => [
                'id'               => $r->id,
                'affiliate_name'   => $r->affiliate_name,
                'platform'         => $r->platform,
                'title'            => $r->title,
                'view_count'       => (int) $r->view_count,
                'rate_per_thousand'=> (float) $r->rate_per_thousand,
                'payment_amount'   => (float) $r->payment_amount,
                'payment_status'   => $r->payment_status,
                'status'           => $r->status,
                'created_at'       => \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i'),
            ]);

        return Inertia::render('finance/reports/Clipper', [
            'rows'    => $rows,
            'summary' => [
                'total'         => (int) ($summary->total ?? 0),
                'total_views'   => (int) ($summary->total_views ?? 0),
                'total_payment' => (float) ($summary->total_payment ?? 0),
                'paid_amount'   => (float) ($summary->paid_amount ?? 0),
            ],
            'filters' => $filters,
            ...$this->routeContext(),
        ]);
    }

    // ── Export ────────────────────────────────────────────────────────────────

    public function export(Request $request, string $type)
    {
        if (str_starts_with(request()->route()->getName(), 'reports.finance.')) {
            abort_unless($request->user()->can(self::ADMIN_EXPORT_PERMISSIONS[$type] ?? ''), 403);
        }

        $filters = $request->only(['date_from', 'date_to']);
        $format  = $request->query('format', 'csv');

        [$headings, $data] = match ($type) {
            'vouchers'  => $this->exportVouchers($filters),
            'discounts' => $this->exportDiscounts($filters),
            'midtrans'  => $this->exportMidtrans($filters),
            'shipper'   => $this->exportShipper($filters),
            'fee-toko'  => $this->exportFeeToko($filters),
            'affiliate' => $this->exportAffiliate($filters),
            'clipper'   => $this->exportClipper($filters),
            default     => abort(404),
        };

        $filename = "laporan-{$type}";

        if ($format === 'excel') {
            return Excel::download(new GenericExport($data, $headings), $filename . '.xlsx');
        }

        return response()->streamDownload(function () use ($headings, $data) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, $headings);
            foreach ($data as $row) { fputcsv($handle, $row); }
            fclose($handle);
        }, $filename . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function exportVouchers(array $filters): array
    {
        $rows = VoucherUsage::query()
            ->join('vouchers', 'voucher_usages.voucher_id', '=', 'vouchers.id')
            ->leftJoin('orders', 'voucher_usages.order_id', '=', 'orders.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('voucher_usages.created_at', '<=', $v))
            ->select('vouchers.code','vouchers.name','vouchers.type','orders.order_number','voucher_usages.discount_applied','voucher_usages.created_at')
            ->orderByDesc('voucher_usages.created_at')->get();

        return [
            ['Kode Voucher','Nama','Tipe','No. Order','Diskon Diterapkan','Tanggal'],
            $rows->map(fn ($r) => [$r->code,$r->name,$r->type,$r->order_number,(float)$r->discount_applied,$r->created_at])->toArray(),
        ];
    }

    private function exportDiscounts(array $filters): array
    {
        $rows = Order::whereRaw('(voucher_discount + COALESCE(shipping_voucher_discount,0)) > 0')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->select('order_number','voucher_code','voucher_discount','shipping_voucher_discount','grand_total','status','created_at')
            ->latest()->get();

        return [
            ['No. Order','Kode Voucher','Diskon Voucher','Diskon Ongkir','Total Diskon','Grand Total','Status','Tanggal'],
            $rows->map(fn ($r) => [$r->order_number,$r->voucher_code,(float)$r->voucher_discount,(float)$r->shipping_voucher_discount,(float)$r->voucher_discount+(float)$r->shipping_voucher_discount,(float)$r->grand_total,$r->status,$r->created_at])->toArray(),
        ];
    }

    private function exportMidtrans(array $filters): array
    {
        $rows = Order::where('payment_method','midtrans')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->select('order_number','midtrans_payment_type','midtrans_transaction_id','grand_total','status','paid_at','created_at')
            ->latest()->get();

        return [
            ['No. Order','Tipe Pembayaran','Transaction ID','Grand Total','Status','Tgl Bayar','Tgl Dibuat'],
            $rows->map(fn ($r) => [$r->order_number,$r->midtrans_payment_type,$r->midtrans_transaction_id,(float)$r->grand_total,$r->status,$r->paid_at,$r->created_at])->toArray(),
        ];
    }

    private function exportShipper(array $filters): array
    {
        $rows = Order::whereNotNull('courier')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->select('order_number','courier','courier_service','shipper_awb','shipping_cost','status','created_at')
            ->latest()->get();

        return [
            ['No. Order','Kurir','Layanan','AWB','Ongkos Kirim','Status','Tanggal'],
            $rows->map(fn ($r) => [$r->order_number,strtoupper($r->courier),$r->courier_service,$r->shipper_awb,(float)$r->shipping_cost,$r->status,$r->created_at])->toArray(),
        ];
    }

    private function exportAffiliate(array $filters): array
    {
        $rows = AffiliateCommission::query()
            ->join('affiliates', 'affiliate_commissions.affiliate_id', '=', 'affiliates.id')
            ->join('users', 'affiliates.user_id', '=', 'users.id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('affiliate_commissions.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('affiliate_commissions.created_at', '<=', $v))
            ->select('users.name','affiliate_commissions.order_total','affiliate_commissions.commission_rate','affiliate_commissions.commission_amount','affiliate_commissions.status','affiliate_commissions.created_at')
            ->latest('affiliate_commissions.created_at')->get();

        return [
            ['Affiliate','Total Order','Rate (%)','Komisi','Status','Tanggal'],
            $rows->map(fn ($r) => [$r->name,(float)$r->order_total,(float)$r->commission_rate,(float)$r->commission_amount,$r->status,$r->created_at])->toArray(),
        ];
    }

    private function exportClipper(array $filters): array
    {
        $rows = ClipperSubmission::query()
            ->join('affiliates', 'clipper_submissions.affiliate_id', '=', 'affiliates.id')
            ->join('users', 'affiliates.user_id', '=', 'users.id')
            ->whereNotNull('clipper_submissions.payment_amount')
            ->when($filters['date_from'] ?? null,      fn ($q, $v) => $q->whereDate('clipper_submissions.created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,        fn ($q, $v) => $q->whereDate('clipper_submissions.created_at', '<=', $v))
            ->select('users.name','clipper_submissions.platform','clipper_submissions.title','clipper_submissions.view_count','clipper_submissions.rate_per_thousand','clipper_submissions.payment_amount','clipper_submissions.payment_status','clipper_submissions.created_at')
            ->latest('clipper_submissions.created_at')->get();

        return [
            ['Affiliate','Platform','Judul','Views','Rate/1K','Pembayaran','Status Bayar','Tanggal'],
            $rows->map(fn ($r) => [$r->name,$r->platform,$r->title,$r->view_count,(float)$r->rate_per_thousand,(float)$r->payment_amount,$r->payment_status,$r->created_at])->toArray(),
        ];
    }

    private function exportFeeToko(array $filters): array
    {
        $rows = Order::whereRaw('(tax_amount > 0 OR service_fee > 0)')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null,   fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->select('order_number','total_product_price','tax_amount','service_fee','grand_total','status','created_at')
            ->latest()->get();

        return [
            ['No. Order','Subtotal Produk','Pajak','Service Fee','Total Fee','Grand Total','Status','Tanggal'],
            $rows->map(fn ($r) => [
                $r->order_number,(float)$r->total_product_price,
                (float)$r->tax_amount,(float)$r->service_fee,
                (float)$r->tax_amount+(float)$r->service_fee,
                (float)$r->grand_total,$r->status,$r->created_at,
            ])->toArray(),
        ];
    }
}
