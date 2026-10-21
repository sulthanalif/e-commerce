<?php

namespace App\Services;

use App\Models\AffiliateCommission;
use App\Models\AffiliateCommissionRule;
use App\Models\AffiliateSkuRate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductSku;
use App\Models\StoreSetting;
use App\Models\VoucherUsage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private VoucherService $voucherService,
        private ShipperService $shipperService,
    ) {}

    public function adminPaginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Order::with(['user', 'sales', 'items'])->latest();

        if (! empty($filters['sales_id'])) {
            $query->where('sales_id', $filters['sales_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('order_number', 'like', '%' . $filters['search'] . '%')
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%' . $filters['search'] . '%'));
            });
        }
        if (! empty($filters['payment_status'])) {
            match ($filters['payment_status']) {
                'unpaid'    => $query->whereIn('status', ['pending', 'reviewing']),
                'paid'      => $query->whereIn('status', ['paid', 'processing', 'shipping', 'completed']),
                'cancelled' => $query->where('status', 'cancelled'),
                default     => null,
            };
        }
        if (! empty($filters['shipping_status'])) {
            match ($filters['shipping_status']) {
                'pending' => $query->where(function ($q) {
                    $q->whereNull('courier')->orWhereNull('shipper_order_id');
                }),
                'menunggu_jemput' => $query->whereNotNull('courier')
                    ->whereNotNull('shipper_order_id')
                    ->whereNull('pickup_requested_at')
                    ->where(function ($q) {
                        $q->whereNull('shipper_tracking_events')
                          ->orWhereRaw("JSON_LENGTH(shipper_tracking_events) = 0")
                          ->orWhereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(shipper_tracking_events, '$[0].status_code')) AS UNSIGNED) < 2000");
                    }),
                'pickup_requested' => $query->whereNotNull('courier')
                    ->whereNotNull('shipper_order_id')
                    ->whereNotNull('pickup_requested_at')
                    ->where(function ($q) {
                        $q->whereNull('shipper_tracking_events')
                          ->orWhereRaw("JSON_LENGTH(shipper_tracking_events) = 0")
                          ->orWhereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(shipper_tracking_events, '$[0].status_code')) AS UNSIGNED) < 2000");
                    }),
                'sudah_dijemput' => $query->whereNotNull('shipper_order_id')
                    ->whereRaw("JSON_LENGTH(IFNULL(shipper_tracking_events, '[]')) > 0")
                    ->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(shipper_tracking_events, '$[0].status_code')) AS UNSIGNED) BETWEEN 2000 AND 3999"),
                'terkirim' => $query->whereNotNull('shipper_order_id')
                    ->whereRaw("JSON_LENGTH(IFNULL(shipper_tracking_events, '[]')) > 0")
                    ->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(shipper_tracking_events, '$[0].status_code')) AS UNSIGNED) >= 4000"),
                default => null,
            };
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function userPaginate(string $userId, int $perPage = 10): LengthAwarePaginator
    {
        return Order::where('user_id', $userId)
            ->with(['items.review'])
            ->latest()
            ->paginate($perPage);
    }

    public function findById(string $id): ?Order
    {
        return Order::with([
            'user', 'sales', 'address', 'voucher',
            'items.productSku.attributeValues.attribute',
            'items.productSku.image',
            'statusHistories.creator',
        ])->find($id);
    }

    public function findByOrderNumber(string $orderNumber): ?Order
    {
        return Order::with([
            'items.productSku.attributeValues.attribute',
            'items.productSku.image',
            'items.review',
            'address',
            'statusHistories',
        ])->where('order_number', $orderNumber)->first();
    }

    /**
     * Validate cart items, calculate totals, create the order.
     *
     * $cartItems: [{ sku_id, qty }]
     */
    public function createFromCheckout(array $payload, ?string $userId): Order
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($payload, $userId) {
            $cartItems = $payload['cart_items'];
            // Validasi & harga dilakukan dengan Pessimistic Locking (lockForUpdate)
            $validated = $this->lockAndValidateItems($cartItems);

            $subtotal     = $validated['subtotal'];
            $shippingCost = (float) ($payload['shipping_cost'] ?? 0);

            // ─── Server-side Shipping Verification ─────────────────────────────
            $isInternalDelivery = ($payload['shipper_rate_id'] ?? null) === 'internal';

            if ($isInternalDelivery) {
                // Daftar tarif hanya menyaring tampilan; request bisa dibuat manual, jadi cek ulang di sini.
                $city = ! empty($payload['address_id'])
                    ? \App\Models\Address::find($payload['address_id'])?->city
                    : ($payload['destination_city'] ?? null);
                if (! $this->internalDeliveryAvailable($subtotal, $city)) {
                    throw new \Exception('Pengiriman oleh toko tidak tersedia untuk alamat atau total belanja ini. Silakan pilih kurir lain.');
                }
                $shippingCost = $this->internalDeliveryCost($subtotal);
            } elseif ($payload['courier'] && $payload['shipper_rate_id'] && $payload['destination_area_id']) {
                $totalWeight = 0;
                foreach ($validated['items'] as $item) {
                    $totalWeight += $item['qty'] * 500; // Default 500g
                }

                $rates = $this->shipperService->getRates([
                    'origin_area_id'      => $this->shipperService->getOriginAreaId(),
                    'destination_area_id' => $payload['destination_area_id'],
                    'weight'              => max(1, $totalWeight / 1000), // convert to kg
                    'item_value'          => $subtotal,
                ]);

                $matched = collect($rates)->first(function($r) use ($payload) {
                    return $r['courier_code'] === strtolower($payload['courier']) &&
                           $r['service_code'] === (string) $payload['shipper_rate_id'];
                });

                if ($matched) {
                    $shippingCost = (float) $matched['price'];
                }
            }

            // Guard: if courier is chosen but no verification ran (no destination_area_id),
            // and no free shipping voucher was submitted, shipping_cost must be > 0 to
            // prevent manipulation via crafted requests.
            $hasFreeShippingVoucher = ! empty($payload['shipping_voucher_code']);
            if (! empty($payload['courier']) && ! $hasFreeShippingVoucher && ! $isInternalDelivery && $shippingCost <= 0) {
                // Fallback to minimum rate from fallback list to prevent 0-cost shipping
                $fallback = collect($this->shipperService->fallbackRates())
                    ->first(fn ($r) => strtolower($r['courier_code']) === strtolower($payload['courier']));
                $shippingCost = $fallback ? (float) $fallback['price'] : 15000;
            }

            // Slot 1: product discount voucher
            $voucherId       = null;
            $voucherCode     = null;
            $voucherDiscount = 0;

            if (! empty($payload['voucher_code'])) {
                // Gunakan mode lock=true agar kuota voucher tidak overused saat serbuan (Flash Sale)
                $result = $this->voucherService->validate($payload['voucher_code'], $subtotal, $userId, $cartItems, true);
                if ($result['valid'] && $result['voucher']->type === 'product_discount') {
                    $voucher         = $result['voucher'];
                    $voucherDiscount = $result['discount'];
                    $voucherId       = $voucher->id;
                    $voucherCode     = $voucher->code;
                } else {
                    throw new \Exception($result['message']);
                }
            }

            // Slot 2: shipping discount voucher
            $shippingVoucherId       = null;
            $shippingVoucherCode     = null;
            $shippingVoucherDiscount = 0;

            if (! empty($payload['shipping_voucher_code'])) {
                $result = $this->voucherService->validate($payload['shipping_voucher_code'], $subtotal, $userId, $cartItems, true);
                if ($result['valid'] && $result['voucher']->type === 'shipping_discount') {
                    $shippingVoucher         = $result['voucher'];
                    $shippingVoucherId       = $shippingVoucher->id;
                    $shippingVoucherCode     = $shippingVoucher->code;
                    $shippingVoucherDiscount = $shippingVoucher->calculateDiscount($subtotal, $shippingCost);
                    
                    // Final shipping cost after discount
                    $shippingCost = max(0, $shippingCost - $shippingVoucherDiscount);
                } else {
                    throw new \Exception($result['message']);
                }
            }

            $serviceFee = $this->serviceFeeFor($payload['payment_method'] ?? 'bank_transfer');
            $grandTotal = max(0, $subtotal - $voucherDiscount + $shippingCost + $serviceFee);

            // ─── Tax Calculation (Inclusive) ───────────────────────────────────
            $taxAmount = 0;
            $taxEnabled = filter_var(\App\Models\StoreSetting::get('tax_enabled', false), FILTER_VALIDATE_BOOLEAN);
            if ($taxEnabled) {
                $taxPct = (float) \App\Models\StoreSetting::get('tax_percentage', 11);
                // Tax component from inclusive price: Total * (pct / (100 + pct))
                // We calculate tax from subtotal after product discount
                $taxBase = max(0, $subtotal - $voucherDiscount);
                $taxAmount = round($taxBase * ($taxPct / (100 + $taxPct)));
            }

            // Resolve receiver info
            $addressId    = $payload['address_id'] ?? null;
            $receiverName = $payload['receiver_name'] ?? null;
            $receiverPhone= $payload['receiver_phone'] ?? null;
            $shippingAddr = $payload['shipping_address'] ?? null;

            if ($addressId) {
                $address = \App\Models\Address::find($addressId);
                if ($address) {
                    $receiverName  = $receiverName  ?? $address->receiver_name;
                    $receiverPhone = $receiverPhone ?? $address->phone_number;
                    $shippingAddr  = $shippingAddr  ?? implode(', ', array_filter([
                        $address->full_address, $address->village, $address->district,
                        $address->city, $address->province, $address->postal_code,
                    ]));
                }
            }

            $orderData = [
                'order_number'        => $this->generateOrderNumber(),
                'user_id'             => $userId,
                'guest_email'         => $userId ? null : ($payload['guest_email'] ?? null),
                'address_id'          => $addressId,
                'voucher_id'          => $voucherId,
                'voucher_code'        => $voucherCode,
                'voucher_discount'    => $voucherDiscount,
                'shipping_voucher_id'       => $shippingVoucherId,
                'shipping_voucher_code'     => $shippingVoucherCode,
                'shipping_voucher_discount' => $shippingVoucherDiscount,
                'total_product_price' => $subtotal,
                'shipping_cost'       => $shippingCost,
                'tax_amount'          => $taxAmount,
                'service_fee'         => $serviceFee,
                'grand_total'         => $grandTotal,
                'status'              => 'pending',
                'payment_method'      => $payload['payment_method'] ?? 'bank_transfer',
                'courier'             => $payload['courier'] ?? null,
                'courier_service'     => $payload['courier_service'] ?? null,
                'estimated_days'      => $payload['estimated_days'] ?? null,
                'notes'                       => $payload['notes'] ?? null,
                'receiver_name'               => $receiverName,
                'receiver_phone'              => $receiverPhone,
                'shipping_address'            => $shippingAddr,
                'shipper_destination_area_id' => $payload['destination_area_id'] ?? null,
                'shipper_rate_id'             => $payload['shipper_rate_id'] ?? null,
            ];

            $order = $this->createLocked($orderData, $validated['items']);

            // Catat penggunaan voucher (Atomic)
            if ($voucherId) {
                \App\Models\VoucherUsage::create([
                    'voucher_id'      => $voucherId,
                    'user_id'         => $userId,
                    'order_id'        => $order->id,
                    'discount_applied'=> $voucherDiscount,
                ]);
                \App\Models\Voucher::where('id', $voucherId)->increment('used_count');
            }

            if ($shippingVoucherId) {
                \App\Models\VoucherUsage::create([
                    'voucher_id'      => $shippingVoucherId,
                    'user_id'         => $userId,
                    'order_id'        => $order->id,
                    'discount_applied'=> $shippingVoucherDiscount,
                ]);
                \App\Models\Voucher::where('id', $shippingVoucherId)->increment('used_count');
            }

            return $order;
        });
    }

    public function createManualOrder(array $payload, string $creatorId, bool $adminBypass = false): Order
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($payload, $creatorId, $adminBypass) {
            $validated = $this->lockAndValidateItems($payload['items']);
            $subtotal     = $validated['subtotal'];
            $shippingCost = (float) ($payload['shipping_cost'] ?? 0);

            $voucherId       = null;
            $voucherCode     = null;
            $voucherDiscount = 0;

            if (! empty($payload['voucher_code'])) {
                $result = $this->voucherService->validate($payload['voucher_code'], $subtotal, null, $payload['items'], true, $adminBypass);
                if ($result['valid'] && $result['voucher']->type === 'product_discount') {
                    $voucher         = $result['voucher'];
                    $voucherDiscount = $result['discount'];
                    $voucherId       = $voucher->id;
                    $voucherCode     = $voucher->code;
                }
            }

            $serviceFee = $this->serviceFeeFor($payload['payment_method'] ?? 'bank_transfer');
            $grandTotal = max(0, $subtotal - $voucherDiscount + $shippingCost + $serviceFee);

            // ─── Tax Calculation (Inclusive) ───────────────────────────────────
            $taxAmount = 0;
            $taxEnabled = filter_var(\App\Models\StoreSetting::get('tax_enabled', false), FILTER_VALIDATE_BOOLEAN);
            if ($taxEnabled) {
                $taxPct = (float) \App\Models\StoreSetting::get('tax_percentage', 11);
                $taxBase = max(0, $subtotal - $voucherDiscount);
                $taxAmount = round($taxBase * ($taxPct / (100 + $taxPct)));
            }

            $shippingAddr = implode(', ', array_filter([
                $payload['full_address'],
                $payload['village'] ?? null,
                $payload['district'],
                $payload['city'],
                $payload['province'],
                $payload['postal_code'] ?? null,
            ]));

            $orderData = [
                'order_number'                => $this->generateOrderNumber(),
                'user_id'                     => $payload['user_id'] ?? null,
                'sales_id'                    => $payload['sales_id'] ?? null,
                'guest_email'                 => empty($payload['user_id']) ? ($payload['customer_email'] ?? null) : null,
                'address_id'                  => null,
                'voucher_id'                  => $voucherId,
                'voucher_code'                => $voucherCode,
                'voucher_discount'            => $voucherDiscount,
                'shipping_voucher_id'         => null,
                'shipping_voucher_code'       => null,
                'shipping_voucher_discount'   => 0,
                'total_product_price'         => $subtotal,
                'shipping_cost'               => $shippingCost,
                'service_fee'                 => $serviceFee,
                'tax_amount'                  => $taxAmount,
                'grand_total'                 => $grandTotal,
                'status'                      => 'pending',
                'payment_method'              => $payload['payment_method'] ?? 'bank_transfer',
                'courier'                     => $payload['courier'] ?? null,
                'courier_service'             => $payload['courier_service'] ?? null,
                'estimated_days'              => $payload['estimated_days'] ?? null,
                'notes'                       => $payload['notes'] ?? null,
                'receiver_name'               => $payload['customer_name'],
                'receiver_phone'              => $payload['customer_phone'],
                'shipping_address'            => $shippingAddr,
                'shipper_destination_area_id' => $payload['destination_area_id'] ?? null,
                'shipper_rate_id'             => $payload['shipper_rate_id'] ?? null,
            ];

            $order = $this->createLocked($orderData, $validated['items'], $creatorId);

            if ($voucherId) {
                VoucherUsage::create([
                    'voucher_id'       => $voucherId,
                    'user_id'          => null,
                    'order_id'         => $order->id,
                    'discount_applied' => $voucherDiscount,
                ]);
                \App\Models\Voucher::where('id', $voucherId)->increment('used_count');
            }

            return $order;
        });
    }

    public function updateStatus(Order $order, string $status, ?string $note = null, ?string $adminId = null): Order
    {
        return DB::transaction(function () use ($order, $status, $note, $adminId) {
            $fresh = Order::lockForUpdate()->find($order->id);
            if ($fresh && $fresh->status === $status) {
                return $fresh;
            }
            $order = $fresh ?? $order;

            $timestamps = [
                'paid'       => 'paid_at',
                'processing' => 'processed_at',
                'shipping'   => 'shipped_at',
                'completed'  => 'completed_at',
                'cancelled'  => 'cancelled_at',
            ];

            $updateData = ['status' => $status];
            if (isset($timestamps[$status])) {
                $updateData[$timestamps[$status]] = now();
            }

            if ($status === 'cancelled' && $order->status !== 'cancelled') {
                foreach ($order->items as $item) {
                    ProductSku::where('id', $item->product_sku_id)->increment('stock', $item->quantity);
                }
                if ($order->voucher_id) {
                    \App\Models\Voucher::where('id', $order->voucher_id)->where('used_count', '>', 0)->decrement('used_count');
                }
                if ($order->shipping_voucher_id) {
                    \App\Models\Voucher::where('id', $order->shipping_voucher_id)->where('used_count', '>', 0)->decrement('used_count');
                }
                \App\Models\VoucherUsage::where('order_id', $order->id)->delete();
            }

            $wasCompleted = $order->status === 'completed';
            $order->update($updateData);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $status,
                'note'       => $note ?? (Order::STATUSES[$status] ?? $status),
                'created_by' => $adminId,
            ]);

            if ($status === 'completed' && ! $wasCompleted) {
                app(\App\Services\PointService::class)->awardForCompletedOrder($order->fresh());
            }

            return $order->fresh();
        });
    }

    public function bulkUpdateStatus(array $ids, string $status, ?string $note = null, ?string $adminId = null): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $status, $note, $adminId) {
            $orders = Order::whereIn('id', $ids)->get();
            foreach ($orders as $order) {
                $this->updateStatus($order, $status, $note, $adminId);
            }
        });
    }

    public function uploadPaymentProof(Order $order, $file): Order
    {
        $path = $file->store('payment-proofs', 'public');
        $order->update(['payment_proof' => $path]);
        return $order->fresh();
    }

    public function updateShipping(Order $order, array $data): Order
    {
        $order->update($data);
        return $order->fresh();
    }

    public function createAffiliateCommissionIfEligible(Order $order): void
    {
        if (! $order->affiliate_id) return;

        DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->find($order->id);

            if ($locked->affiliateCommission()->exists()) return;

            $affiliate = $locked->affiliate;
            if (! $affiliate || $affiliate->status !== 'active') {
                Log::info('Commission skipped: affiliate not active', [
                    'order_id'     => $order->id,
                    'affiliate_id' => $order->affiliate_id,
                ]);
                return;
            }

            $globalRate     = (float) StoreSetting::get('affiliate_commission_rate', 5);
            $globalSkuRates = AffiliateSkuRate::pluck('commission_rate', 'sku_code');

            $rules = AffiliateCommissionRule::whereHas('affiliates',
                    fn($q) => $q->where('affiliate_id', $affiliate->id))
                ->where('is_active', true)
                ->where(fn($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', now()))
                ->where(fn($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', now()))
                ->with(['skus', 'categories', 'brands'])
                ->get()
                ->groupBy('type');

            $allRules = $rules->flatten();

            $commissionItems = [];
            foreach ($locked->items()->with('productSku.product')->get() as $item) {
                $brandId    = $item->productSku?->product?->brand_id;
                $categoryId = $item->productSku?->product?->category_id;
                $rate       = null;
                $source     = null;

                $eff        = fn($r, $val) => (float) ($val ?? $r->commission_rate ?? $globalRate);
                $isExcluded = fn($r) => $r->skus->contains(
                    fn($s) => $s->sku_code === $item->sku_code && $s->is_excluded
                );

                $skuDirect = $rules->get('sku', collect())->filter(fn($r) =>
                    $r->skus->contains(fn($s) => $s->sku_code === $item->sku_code && ! $s->is_excluded)
                );
                if ($skuDirect->isNotEmpty()) {
                    $best   = $skuDirect->sortByDesc(fn($r) => $eff($r, $r->skus->firstWhere('sku_code', $item->sku_code)?->commission_rate))->first();
                    $rate   = $eff($best, $best->skus->firstWhere('sku_code', $item->sku_code)?->commission_rate);
                    $source = $best->name;
                }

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

                if ($rate === null) {
                    $catchAll = $allRules->filter(fn($r) => $r->commission_rate !== null);
                    if ($catchAll->isNotEmpty()) {
                        $best   = $catchAll->sortByDesc(fn($r) => (float) $r->commission_rate)->first();
                        $rate   = (float) $best->commission_rate;
                        $source = $best->name . ' (catch-all)';
                    }
                }

                if ($rate === null) {
                    $rate   = isset($globalSkuRates[$item->sku_code]) ? (float) $globalSkuRates[$item->sku_code] : $globalRate;
                    $source = isset($globalSkuRates[$item->sku_code]) ? 'Rate SKU Global' : 'Rate Global';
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
            $effectiveRate   = $locked->grand_total > 0
                ? round($totalCommission / $locked->grand_total * 100, 2)
                : 0;

            $commission = AffiliateCommission::create([
                'affiliate_id'      => $locked->affiliate_id,
                'order_id'          => $locked->id,
                'order_total'       => $locked->grand_total,
                'commission_rate'   => $effectiveRate,
                'commission_amount' => round($totalCommission, 2),
                'status'            => 'pending',
            ]);

            $commission->items()->createMany($commissionItems);
        });
    }

    private function lockAndValidateItems(array $cartItems): array
    {
        $items    = [];
        $subtotal = 0;

        foreach ($cartItems as $cartItem) {
            $sku = ProductSku::with(['image', 'product.images', 'discountItems' => function ($q) {
                $q->whereHas('discount', fn ($dq) => $dq
                    ->where('is_active', true)
                    ->where('start_date', '<=', now())
                    ->where('end_date', '>=', now())
                );
            }])->lockForUpdate()->findOrFail($cartItem['sku_id']);

            if ($sku->stock < $cartItem['qty']) {
                throw new \Exception("Stok produk \"{$sku->product->name}\" tidak mencukupi. Tersedia: {$sku->stock}.");
            }

            $basePrice             = (float) $sku->price;
            $discItem              = $sku->discountItems->first();
            $finalPrice            = $basePrice;
            $appliedDiscountItemId = null;

            if ($discItem) {
                if ($discItem->max_qty !== null) {
                    $soldQty = \App\Models\OrderItem::where('discount_item_id', $discItem->id)
                        ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled']))
                        ->sum('quantity');
                    if ($soldQty >= $discItem->max_qty) {
                        $discItem = null;
                    }
                }

                if ($discItem) {
                    $finalPrice = $discItem->type === 'percentage'
                        ? round($basePrice * (1 - $discItem->value / 100))
                        : max(0, $basePrice - (float) $discItem->value);
                    $appliedDiscountItemId = $discItem->id;
                }
            }

            $subtotal += $finalPrice * $cartItem['qty'];

            $imagePath = $sku->image?->image_path
                ?? \App\Helpers\ImageHandler::firstImagePath($sku->product->images);
            $items[] = [
                'sku_id'           => $sku->id,
                'sku_code'         => $sku->sku_code,
                'qty'              => $cartItem['qty'],
                'price'            => $finalPrice,
                'name'             => $sku->product->name,
                'image'            => $imagePath ? '/storage/' . $imagePath : null,
                'discount_item_id' => $appliedDiscountItemId,
            ];
        }

        return ['items' => $items, 'subtotal' => $subtotal];
    }

    private function createLocked(array $data, array $items, ?string $creatorId = null): Order
    {
        $order = Order::create($data);

        foreach ($items as $item) {
            OrderItem::create([
                'order_id'          => $order->id,
                'product_sku_id'    => $item['sku_id'],
                'quantity'          => $item['qty'],
                'price_at_purchase' => $item['price'],
                'product_name'      => $item['name'],
                'sku_code'          => $item['sku_code'] ?? null,
                'product_image'     => $item['image'] ?? null,
                'discount_item_id'  => $item['discount_item_id'] ?? null,
            ]);

            ProductSku::where('id', $item['sku_id'])->decrement('stock', $item['qty']);
        }

        $note = $creatorId
            ? 'Pesanan dibuat secara manual oleh admin/sales.'
            : 'Pesanan berhasil dibuat.';

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => $note,
            'created_by' => $creatorId,
        ]);

        return $order->fresh(['items']);
    }

    /** Biaya layanan per metode bayar. Setelan Promo & Poin: bisa dibatasi ke payment gateway saja. */
    public function serviceFeeFor(string $paymentMethod): float
    {
        $gatewayOnly = filter_var(StoreSetting::get('service_fee_gateway_only', '1'), FILTER_VALIDATE_BOOLEAN);

        if ($gatewayOnly && $paymentMethod !== 'midtrans') {
            return 0;
        }

        return (float) StoreSetting::get('service_fee', 0);
    }

    /**
     * Kurir toko boleh dipakai untuk subtotal & kota ini? Satu aturan untuk daftar tarif dan pembuatan order.
     * Kota kosong hanya lolos kalau area kurir toko "Seluruh Indonesia".
     */
    public function internalDeliveryAvailable(float $subtotal, ?string $city): bool
    {
        $raw = StoreSetting::allAsArray();

        if (! filter_var($raw['internal_delivery_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $minOrder = (float) ($raw['internal_delivery_min_order'] ?? 0);
        if ($minOrder > 0 && $subtotal < $minOrder) {
            return false;
        }

        $area = $raw['internal_delivery_area'] ?? 'all';
        if ($area === 'all') {
            return true;
        }

        $keywords = $area === 'jabodetabek'
            ? ['jakarta', 'bogor', 'depok', 'tangerang', 'bekasi']
            : (json_decode($raw['internal_delivery_cities'] ?? '[]', true) ?? []);
        $city = strtolower(trim((string) $city));

        foreach ($keywords as $keyword) {
            $keyword = strtolower(trim((string) $keyword));
            if ($city !== '' && $keyword !== '' && str_contains($city, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /** Ongkir kurir toko: gratis kalau subtotal mencapai batas gratis ongkir (0 = tidak ada gratis ongkir). */
    public function internalDeliveryCost(float $subtotal): float
    {
        $freeMin = (float) StoreSetting::get('internal_delivery_free_min_order', 0);

        if ($freeMin > 0 && $subtotal >= $freeMin) {
            return 0;
        }

        return (float) StoreSetting::get('internal_delivery_cost', 0);
    }

    private function generateOrderNumber(): string
    {
        $date   = now()->format('Ymd');
        $prefix = 'ORD-' . $date;

        // Use DB lock to prevent duplicate order numbers under concurrent requests
        $lastOrder = Order::whereDate('created_at', now()->today())
            ->where('order_number', 'LIKE', $prefix . '%')
            ->orderBy('order_number', 'desc')
            ->lockForUpdate()
            ->first();

        $newSequence = $lastOrder
            ? str_pad((int) substr($lastOrder->order_number, -4) + 1, 4, '0', STR_PAD_LEFT)
            : '0001';

        return $prefix . $newSequence;
    }
}
