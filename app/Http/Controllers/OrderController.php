<?php

namespace App\Http\Controllers;

use App\Jobs\CreateShipperShipment;
use App\Jobs\SyncShipperOrderStatus;
use App\Models\ActivityLog;
use App\Models\AffiliateCommission;
use App\Models\AffiliateCommissionItem;
use App\Models\AffiliateCommissionRule;
use App\Models\AffiliateSkuRate;
use App\Models\StoreSetting;
use App\Mail\OrderCancelledMail;
use App\Mail\OrderCompletedMail;
use App\Mail\OrderProcessingMail;
use App\Mail\OrderShippedMail;
use App\Mail\PaymentConfirmedMail;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\ShipperService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route as RouteFacade;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private OrderService    $service,
        private ShipperService  $shipper,
        private MidtransService $midtrans,
    ) {}

    // ── Admin ─────────────────────────────────────────────────────────

    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'search', 'payment_status', 'shipping_status']);
        $perPage = $request->integer('per_page', 20);

        // H1: sales hanya bisa lihat order miliknya sendiri
        if (str_starts_with(RouteFacade::currentRouteName() ?? '', 'sales-dashboard.')
            && auth()->user()->hasRole('sales')) {
            $filters['sales_id'] = auth()->id();
        }

        $orders  = $this->service->adminPaginate($filters, $perPage);

        $routeBase = str_starts_with(RouteFacade::currentRouteName() ?? '', 'sales-dashboard.')
            ? 'sales-dashboard.orders'
            : 'transactions.orders';

        return Inertia::render('orders/Index', [
            'routeBase' => $routeBase,
            'orders'  => $orders->through(fn ($o) => [
                'id'             => $o->id,
                'order_number'   => $o->order_number,
                'status'         => $o->status,
                'status_label'   => $o->status_label,
                'grand_total'    => (float) $o->grand_total,
                'payment_method' => $o->payment_method,
                'courier'          => $o->courier,
                'courier_service'  => $o->courier_service,
                'receiver_name'    => $o->receiver_name,
                'receiver_phone'   => $o->receiver_phone,
                'shipper_order_id'     => $o->shipper_order_id,
                'shipper_awb'          => $o->shipper_awb,
                'pickup_requested_at'  => $o->pickup_requested_at?->translatedFormat('d M Y, H:i'),
                'shipping_status'      => $this->computeShippingStatus($o),
                'user'             => $o->user ? ['name' => $o->user->name, 'email' => $o->user->email] : null,
                'sales'            => $o->sales ? ['name' => $o->sales->name] : null,
                'created_at'       => $o->created_at->translatedFormat('d M Y, H:i'),
                'paid_at'          => $o->paid_at?->translatedFormat('d M Y'),
            ]),
            'filters' => $filters,
        ]);
    }

    public function show(string $id): Response
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        // H1: sales hanya bisa lihat order miliknya sendiri
        if (str_starts_with(RouteFacade::currentRouteName() ?? '', 'sales-dashboard.')
            && auth()->user()->hasRole('sales')) {
            abort_if($order->sales_id !== auth()->id(), 403);
        }

        $routeBase = str_starts_with(RouteFacade::currentRouteName() ?? '', 'sales-dashboard.')
            ? 'sales-dashboard.orders'
            : 'transactions.orders';

        return Inertia::render('orders/Show', [
            'order'     => $this->formatOrder($order),
            'statuses'  => Order::STATUSES,
            'routeBase' => $routeBase,
        ]);
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(Order::STATUSES))],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        // H2: validasi transisi status yang diizinkan
        if (! $order->canTransitionTo($request->status)) {
            return back()->withErrors(['status' => "Tidak dapat mengubah status dari '{$order->status}' ke '{$request->status}'."]);
        }

        $success = $this->processStatusUpdate($order, $request->status, $request->note);

        if (! $success) {
            return back(); // Error message is already flashed in processStatusUpdate
        }

        $actionKey = match ($request->status) {
            'paid'       => 'approve_payment',
            'processing' => 'process_order',
            'cancelled'  => 'cancel_order',
            default      => 'update',
        };
        $statusLabel = Order::STATUSES[$request->status] ?? $request->status;
        ActivityLog::record('order', $actionKey, "Mengubah status pesanan #{$order->order_number} menjadi '{$statusLabel}'", Order::class, $id, $order->order_number);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $request->validate([
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['required', 'string', 'exists:orders,id'],
            'status' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(Order::STATUSES))],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        $orders = Order::whereIn('id', $request->ids)->get();
        $successCount = 0;
        $failCount = 0;

        foreach ($orders as $order) {
            if ($this->processStatusUpdate($order, $request->status, $request->note)) {
                $successCount++;
            } else {
                $failCount++;
            }
        }

        $statusLabel = Order::STATUSES[$request->status] ?? $request->status;
        ActivityLog::record('order', 'bulk_update', "Bulk update {$successCount} pesanan ke status '{$statusLabel}'" . ($failCount ? ", {$failCount} gagal" : ''));

        if ($failCount > 0 && $successCount > 0) {
            return back()->with('success', "{$successCount} pesanan diperbarui, {$failCount} gagal (cek log Shipper).");
        } elseif ($failCount > 0) {
            return back(); // Error message already flashed
        }

        return back()->with('success', "{$successCount} pesanan berhasil diperbarui.");
    }

    public function bulkPickup(Request $request): RedirectResponse
    {
        $request->validate([
            'ids'        => ['required', 'array', 'min:1'],
            'ids.*'      => ['required', 'string', 'exists:orders,id'],
            'start_time' => ['nullable', 'string'],
            'end_time'   => ['nullable', 'string'],
        ]);

        $orders = Order::whereIn('id', $request->ids)->get();
        $successCount = 0;
        $failCount = 0;
        $errors = [];

        foreach ($orders as $order) {
            if ($order->shipper_rate_id === 'internal' || strtolower($order->courier ?? '') === 'internal') {
                $failCount++;
                $errors[] = "Order #{$order->order_number} menggunakan pengiriman internal.";
                continue;
            }

            if (! $order->shipper_order_id) {
                $failCount++;
                $errors[] = "Order #{$order->order_number} belum memiliki ID Shipper.";
                continue;
            }

            $result = $this->shipper->requestPickup(
                $order->shipper_order_id,
                $request->start_time,
                $request->end_time,
            );

            if ($result['success']) {
                $successCount++;
                $order->update(['pickup_requested_at' => now()]);
            } else {
                $failCount++;
                $errors[] = "Order #{$order->order_number}: " . ($result['message'] ?? 'Gagal request pickup');
            }
        }

        ActivityLog::record('order', 'bulk_pickup', "Bulk request pickup: {$successCount} berhasil" . ($failCount ? ", {$failCount} gagal" : '') . " dari " . count($request->ids) . " pesanan");

        if ($failCount > 0) {
            $msg = "{$successCount} pickup berhasil, {$failCount} gagal.";
            if (count($errors) > 0) {
                $msg .= " Detail: " . implode(', ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? '...' : '');
            }
            return back()->with($successCount > 0 ? 'success' : 'error', $msg);
        }

        return back()->with('success', "Berhasil me-request pickup untuk {$successCount} pesanan.");
    }

    private function processStatusUpdate(Order $order, string $status, ?string $note = null): bool
    {
        $oldStatus = $order->status;
        if ($oldStatus === $status) return true;

        // Proceed with status update immediately (non-blocking)
        $this->service->updateStatus($order, $status, $note, auth()->id());
        $order->refresh();

        // Dispatch background jobs after status update
        if ($status === 'processing') {
            if (! $order->shipper_order_id) {
                // Create Shipper shipment in background — skips automatically for internal delivery
                CreateShipperShipment::dispatch($order->id);
            } else {
                SyncShipperOrderStatus::dispatch($order->id)->delay(now()->addHours(2));
            }
        } elseif ($status === 'shipping' && $order->shipper_order_id) {
            SyncShipperOrderStatus::dispatch($order->id)->delay(now()->addHours(2));
        }

        if ($status === 'cancelled' && $order->affiliate_id) {
            AffiliateCommission::where('order_id', $order->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);
        }

        if ($status === 'completed' && $order->affiliate_id) {
            DB::transaction(function () use ($order) {
                // C1: lock order untuk cegah double commission dari concurrent request
                $locked = Order::lockForUpdate()->find($order->id);

                if ($locked->affiliateCommission()->exists()) {
                    return; // sudah dibuat oleh request concurrent
                }

                $affiliate = $locked->affiliate;

                // H3: skip commission jika affiliate tidak aktif
                if (! $affiliate || $affiliate->status !== 'active') {
                    Log::info('Commission skipped: affiliate not active', [
                        'order_id'         => $order->id,
                        'affiliate_id'     => $order->affiliate_id,
                        'affiliate_status' => $affiliate?->status,
                    ]);
                    return;
                }

                $this->createAffiliateCommission($locked, $affiliate);
            });
        }

        $email = $order->user?->email ?? $order->guest_email;
        if ($email) {
            match ($status) {
                'paid'       => Mail::to($email)->queue(new PaymentConfirmedMail($order)),
                'processing' => Mail::to($email)->queue(new OrderProcessingMail($order)),
                'shipping'   => Mail::to($email)->queue(new OrderShippedMail($order)),
                'completed'  => Mail::to($email)->queue(new OrderCompletedMail($order)),
                'cancelled'  => Mail::to($email)->queue(new OrderCancelledMail($order)),
                default      => null,
            };
        }

        return true;
    }

    private function createAffiliateCommission(Order $order, \App\Models\Affiliate $affiliate): void
    {
        $globalRate = (float) StoreSetting::get('affiliate_commission_rate', 5);

        $rules = AffiliateCommissionRule::whereHas('affiliates',
                fn($q) => $q->where('affiliate_id', $affiliate->id))
            ->where('is_active', true)
            ->where(fn($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', now()))
            ->where(fn($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', now()))
            ->with(['skus', 'categories', 'brands'])
            ->get()
            ->groupBy('type');

        $globalSkuRates = AffiliateSkuRate::pluck('commission_rate', 'sku_code');
        $allRules       = $rules->flatten();

        $commissionItems = [];
        foreach ($order->items()->with('productSku.product')->get() as $item) {
            $brandId    = $item->productSku?->product?->brand_id;
            $categoryId = $item->productSku?->product?->category_id;

            $rate   = null;
            $source = null;

            $eff = fn($r, $val) => (float) ($val ?? $r->commission_rate ?? $globalRate);
            $isExcluded = fn($r) => $r->skus->contains(
                fn($s) => $s->sku_code === $item->sku_code && $s->is_excluded
            );

            // P1: Direct SKU in type=sku rule (not excluded)
            $skuDirect = $rules->get('sku', collect())->filter(fn($r) =>
                $r->skus->contains(fn($s) => $s->sku_code === $item->sku_code && ! $s->is_excluded)
            );
            if ($skuDirect->isNotEmpty()) {
                $best   = $skuDirect->sortByDesc(fn($r) => $eff($r, $r->skus->firstWhere('sku_code', $item->sku_code)?->commission_rate))->first();
                $rate   = $eff($best, $best->skus->firstWhere('sku_code', $item->sku_code)?->commission_rate);
                $source = $best->name;
            }

            // P2: Extra SKU in type=category|brand rule (not excluded)
            if ($rate === null) {
                $skuExtra = $allRules->filter(fn($r) =>
                    in_array($r->type, ['category', 'brand']) &&
                    $r->skus->contains(fn($s) => $s->sku_code === $item->sku_code && ! $s->is_excluded)
                );
                if ($skuExtra->isNotEmpty()) {
                    $best   = $skuExtra->sortByDesc(fn($r) => $eff($r, $r->skus->firstWhere('sku_code', $item->sku_code)?->commission_rate))->first();
                    $rate   = $eff($best, $best->skus->firstWhere('sku_code', $item->sku_code)?->commission_rate);
                    $source = $best->name;
                }
            }

            // P3: Brand match
            if ($rate === null && $brandId) {
                $brandMatch = $rules->get('brand', collect())->filter(fn($r) =>
                    $r->brands->contains('id', $brandId) && ! $isExcluded($r)
                );
                if ($brandMatch->isNotEmpty()) {
                    $best   = $brandMatch->sortByDesc(fn($r) => $eff($r, $r->brands->firstWhere('id', $brandId)?->pivot?->commission_rate))->first();
                    $rate   = $eff($best, $best->brands->firstWhere('id', $brandId)?->pivot?->commission_rate);
                    $source = $best->name;
                }
            }

            // P4: Category match
            if ($rate === null && $categoryId) {
                $catMatch = $rules->get('category', collect())->filter(fn($r) =>
                    $r->categories->contains('id', $categoryId) && ! $isExcluded($r)
                );
                if ($catMatch->isNotEmpty()) {
                    $best   = $catMatch->sortByDesc(fn($r) => $eff($r, $r->categories->firstWhere('id', $categoryId)?->pivot?->commission_rate))->first();
                    $rate   = $eff($best, $best->categories->firstWhere('id', $categoryId)?->pivot?->commission_rate);
                    $source = $best->name;
                }
            }

            // P5: Catch-all
            if ($rate === null) {
                $catchAll = $allRules->filter(fn($r) => $r->commission_rate !== null);
                if ($catchAll->isNotEmpty()) {
                    $best   = $catchAll->sortByDesc(fn($r) => (float) $r->commission_rate)->first();
                    $rate   = (float) $best->commission_rate;
                    $source = $best->name . ' (catch-all)';
                }
            }

            // P6: Global rate
            if ($rate === null) {
                if (isset($globalSkuRates[$item->sku_code])) {
                    $rate   = (float) $globalSkuRates[$item->sku_code];
                    $source = 'Rate SKU Global';
                } else {
                    $rate   = $globalRate;
                    $source = 'Rate Global';
                }
            }

            $commissionItems[] = [
                'sku_code'          => $item->sku_code,
                'quantity'          => $item->quantity,
                'unit_price'        => $item->price_at_purchase,
                'commission_rate'   => $rate,
                'source'            => $source,
                'commission_amount' => round($item->price_at_purchase * $item->quantity * $rate / 100, 2),
            ];
        }

        $totalCommission = array_sum(array_column($commissionItems, 'commission_amount'));
        $effectiveRate   = $order->grand_total > 0
            ? round($totalCommission / $order->grand_total * 100, 2)
            : 0;

        $commission = AffiliateCommission::create([
            'affiliate_id'      => $order->affiliate_id,
            'order_id'          => $order->id,
            'order_total'       => $order->grand_total,
            'commission_rate'   => $effectiveRate,
            'commission_amount' => round($totalCommission, 2),
            'status'            => 'pending',
        ]);

        $commission->items()->createMany($commissionItems);
    }

    public function updateShipping(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
            'courier'         => ['nullable', 'string', 'max:50'],
            'courier_service' => ['nullable', 'string', 'max:50'],
            'estimated_days'  => ['nullable', 'string', 'max:50'],
            'shipper_awb'     => ['nullable', 'string', 'max:100'],
        ]);

        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        $this->service->updateShipping($order, $request->only([
            'tracking_number', 'courier', 'courier_service', 'estimated_days', 'shipper_awb',
        ]));

        return back()->with('success', 'Informasi pengiriman berhasil disimpan.');
    }

    public function syncShipper(string $id): RedirectResponse
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        if ($order->shipper_rate_id === 'internal' || strtolower($order->courier ?? '') === 'internal') {
            return back()->with('error', 'Pesanan ini menggunakan pengiriman internal.');
        }

        if (! $order->shipper_order_id) {
            return back()->with('error', 'Order ini belum memiliki Shipper Order ID.');
        }

        SyncShipperOrderStatus::dispatchSync($order->id);

        return back()->with('success', 'Sinkronisasi status dari Shipper selesai.');
    }

    public function pickupTimeslots(string $id): \Illuminate\Http\JsonResponse
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        if ($order->shipper_rate_id === 'internal' || strtolower($order->courier ?? '') === 'internal') {
            return response()->json(['slots' => []]);
        }

        $slots = $this->shipper->getPickupTimeslots();

        return response()->json(['slots' => $slots]);
    }

    public function requestPickup(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'start_time' => ['nullable', 'string'],
            'end_time'   => ['nullable', 'string'],
        ]);

        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        if ($order->shipper_rate_id === 'internal' || strtolower($order->courier ?? '') === 'internal') {
            return back()->with('error', 'Pesanan ini menggunakan pengiriman internal.');
        }

        if (! $order->shipper_order_id) {
            return back()->with('error', 'Order ini belum memiliki Shipper Order ID.');
        }

        $result = $this->shipper->requestPickup(
            $order->shipper_order_id,
            $request->start_time,
            $request->end_time,
        );

        if ($result['success']) {
            $order->update(['pickup_requested_at' => now()]);
            $msg = 'Permintaan penjemputan berhasil dikirim ke Shipper.';
            if ($result['pickup_code']) {
                $msg .= ' Kode pickup: ' . $result['pickup_code'];
            }
            return back()->with('success', $msg);
        }

        return back()->with('error', 'Gagal request penjemputan: ' . $result['message']);
    }

    public function createShipperOrder(string $id): RedirectResponse
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        if ($order->shipper_rate_id === 'internal' || strtolower($order->courier ?? '') === 'internal') {
            return back()->with('error', 'Pesanan ini menggunakan pengiriman internal, tidak perlu terhubung ke Shipper.');
        }

        if ($order->shipper_order_id) {
            return back()->with('error', 'Pesanan ini sudah terhubung dengan Shipper.');
        }

        $order->load('items', 'address');
        $result = $this->shipper->createOrderForOrder($order);

        if ($result['success']) {
            $order->update([
                'shipper_order_id' => $result['order_id'],
                'shipper_awb'      => $result['awb'] ?? null,
                'tracking_number'  => $result['awb'] ?? $order->tracking_number,
            ]);

            return back()->with('success', 'Berhasil membuat pengiriman di Shipper.');
        }

        return back()->with('error', 'Gagal membuat pengiriman di Shipper: ' . $result['message']);
    }

    // ── User (order history) ──────────────────────────────────────────

    public function userIndex(): Response
    {
        $orders = $this->service->userPaginate(auth()->id(), 10);

        return Inertia::render('frontend/OrderHistory', [
            'orders'   => $orders->through(fn ($o) => [
                'id'           => $o->id,
                'order_number' => $o->order_number,
                'status'       => $o->status,
                'status_label' => $o->status_label,
                'grand_total'  => (float) $o->grand_total,
                'item_count'   => $o->items->count(),
                'first_item'   => $o->items->first() ? [
                    'name'  => $o->items->first()->product_name,
                    'image' => $o->items->first()->product_image,
                ] : null,
                'created_at'            => $o->created_at->translatedFormat('d M Y'),
                'pending_reviews_count' => $o->status === 'completed'
                    ? $o->items->filter(fn ($i) => $i->review === null)->count()
                    : 0,
            ]),
        ]);
    }

    public function invoice(string $id): HttpResponse
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        $pdf = Pdf::loadView('invoice', ['order' => $order])
            ->setPaper('a4', 'portrait');

        return $pdf->download("Invoice-{$order->order_number}.pdf");
    }

    public function receipt(string $id): mixed
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        if ($order->shipper_order_id) {
            $url = $this->shipper->getDocument($order->shipper_order_id, 'RCP');
            \Illuminate\Support\Facades\Log::info('Packing slip request', [
                'order_id'         => $order->id,
                'order_number'     => $order->order_number,
                'shipper_order_id' => $order->shipper_order_id,
                'shipper_url'      => $url,
            ]);
            if ($url) {
                return redirect($url);
            }
        }

        $pdf = Pdf::loadView('packing-slip', ['order' => $order])
            ->setPaper('a4', 'portrait');

        return $pdf->stream("PackingSlip-{$order->order_number}.pdf");
    }

    public function shipperLabel(string $id): mixed
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        // Try Shipper API first for their official label
        if ($order->shipper_order_id) {
            $url = $this->shipper->getDocument($order->shipper_order_id, 'LBL');
            \Illuminate\Support\Facades\Log::info('Shipping label request', [
                'order_id'         => $order->id,
                'order_number'     => $order->order_number,
                'shipper_order_id' => $order->shipper_order_id,
                'shipper_url'      => $url,
            ]);
            if ($url) {
                return redirect($url);
            }
        }

        // Fallback: generate our own shipping label PDF
        $pdf = Pdf::loadView('shipping-label', ['order' => $order])
            ->setPaper('a5', 'portrait');

        return $pdf->stream("Label-{$order->order_number}.pdf");
    }

    private function formatOrder(Order $order): array
    {
        return [
            'id'               => $order->id,
            'order_number'     => $order->order_number,
            'status'           => $order->status,
            'status_label'     => $order->status_label,
            'payment_method'            => $order->payment_method,
            'payment_proof'             => $order->payment_proof ? '/storage/' . $order->payment_proof : null,
            'midtrans_snap_token'       => $order->midtrans_snap_token,
            'midtrans_snap_url'         => $order->midtrans_snap_token
                ? ($this->midtrans->isProduction()
                    ? 'https://app.midtrans.com/snap/v2/vtweb/' . $order->midtrans_snap_token
                    : 'https://app.sandbox.midtrans.com/snap/v2/vtweb/' . $order->midtrans_snap_token)
                : null,
            'midtrans_order_id'         => $order->midtrans_order_id,
            'midtrans_transaction_id'   => $order->midtrans_transaction_id,
            'midtrans_payment_type'     => $order->midtrans_payment_type,
            'midtrans_payment_details'  => $order->midtrans_payment_details,
            'selected_midtrans_method'  => $order->selected_midtrans_method,
            'courier'          => $order->courier,
            'courier_service'  => $order->courier_service,
            'estimated_days'   => $order->estimated_days,
            'tracking_number'     => $order->tracking_number,
            'shipper_order_id'    => $order->shipper_order_id,
            'shipper_awb'         => $order->shipper_awb,
            'pickup_requested_at' => $order->pickup_requested_at?->translatedFormat('d M Y, H:i'),
            'tracking_events'     => $order->shipper_tracking_events ?? [],
            'total_product_price' => (float) $order->total_product_price,
            'shipping_cost'             => (float) $order->shipping_cost,
            'service_fee'               => (float) $order->service_fee,
            'voucher_discount'          => (float) $order->voucher_discount,
            'shipping_voucher_discount' => (float) $order->shipping_voucher_discount,
            'grand_total'               => (float) $order->grand_total,
            'voucher_code'              => $order->voucher_code,
            'shipping_voucher_code'     => $order->shipping_voucher_code,
            'notes'                 => $order->notes,
            'receiver_name'    => $order->receiver_name,
            'receiver_phone'   => $order->receiver_phone,
            'shipping_address' => $order->shipping_address,
            'guest_email'      => $order->guest_email,
            'created_at'       => $order->created_at->translatedFormat('d F Y, H:i'),
            'paid_at'          => $order->paid_at?->translatedFormat('d F Y, H:i'),
            'processed_at'     => $order->processed_at?->translatedFormat('d F Y, H:i'),
            'shipped_at'       => $order->shipped_at?->translatedFormat('d F Y, H:i'),
            'completed_at'     => $order->completed_at?->translatedFormat('d F Y, H:i'),
            'cancelled_at'     => $order->cancelled_at?->translatedFormat('d F Y, H:i'),
            'user'             => $order->user ? [
                'id'    => $order->user->id,
                'name'  => $order->user->name,
                'email' => $order->user->email,
            ] : null,
            'sales'            => $order->sales ? [
                'id'   => $order->sales->id,
                'name' => $order->sales->name,
            ] : null,
            'address'          => $order->address ? [
                'label'         => $order->address->label,
                'receiver_name' => $order->address->receiver_name,
                'phone_number'  => $order->address->phone_number,
                'full_address'  => $order->address->full_address,
                'province'      => $order->address->province,
                'city'          => $order->address->city,
                'district'      => $order->address->district,
                'postal_code'   => $order->address->postal_code,
            ] : null,
            'items'            => $order->items->map(fn ($item) => [
                'id'                => $item->id,
                'product_name'      => $item->product_name,
                'sku_code'          => $item->sku_code,
                'product_image'     => $item->product_image
                    ?? ($item->productSku?->image?->image_path
                        ? '/storage/' . $item->productSku->image->image_path
                        : null),
                'quantity'          => $item->quantity,
                'price_at_purchase' => (float) $item->price_at_purchase,
                'subtotal'          => (float) $item->price_at_purchase * $item->quantity,
                'variant_label'     => $item->productSku?->attributeValues
                    ->map(fn ($v) => $v->attribute->name . ': ' . $v->value)
                    ->join(' / ') ?: null,
            ])->toArray(),
            'status_histories' => $order->statusHistories->map(fn ($h) => [
                'status'       => $h->status,
                'status_label' => Order::STATUSES[$h->status] ?? $h->status,
                'note'         => $h->note,
                'created_by'   => $h->creator?->name ?? 'Sistem',
                'created_at'   => $h->created_at->translatedFormat('d F Y, H:i'),
            ])->toArray(),
        ];
    }

    // pending | disiapkan | menunggu_jemput | pickup_requested | sudah_dijemput | terkirim
    private function computeShippingStatus(Order $order): string
    {
        if (! $order->courier) return 'pending';

        // Internal delivery: derive status from order status, not Shipper API
        if (strtolower($order->courier) === 'internal' || $order->shipper_rate_id === 'internal') {
            return match ($order->status) {
                'processing' => 'disiapkan',
                'shipping'   => 'sudah_dijemput',
                'completed'  => 'terkirim',
                default      => 'pending',
            };
        }

        if (! $order->shipper_order_id) return 'pending';

        $events     = $order->shipper_tracking_events ?? [];
        $latestCode = (int) ($events[0]['status_code'] ?? 0);

        if (empty($events) || $latestCode < 2000) {
            return $order->pickup_requested_at ? 'pickup_requested' : 'menunggu_jemput';
        }

        if ($latestCode >= 4000) return 'terkirim';

        return 'sudah_dijemput'; // 2000–3999: paket dijemput / dalam pengiriman
    }
}
