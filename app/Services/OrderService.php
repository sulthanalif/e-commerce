<?php

namespace App\Services;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\Order;
use App\Models\ProductSku;
use App\Models\StoreSetting;
use App\Models\VoucherUsage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private OrderRepositoryInterface $repository,
        private VoucherService           $voucherService,
        private ShipperService           $shipperService,
    ) {}

    public function adminPaginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->repository->adminPaginate($filters, $perPage);
    }

    public function userPaginate(string $userId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->repository->userPaginate($userId, $perPage);
    }

    public function findById(string $id): ?Order
    {
        return $this->repository->findById($id);
    }

    public function findByOrderNumber(string $orderNumber): ?Order
    {
        return $this->repository->findByOrderNumber($orderNumber);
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
            $validated = $this->repository->lockAndValidateItems($cartItems);

            $subtotal     = $validated['subtotal'];
            $shippingCost = (float) ($payload['shipping_cost'] ?? 0);

            // ─── Server-side Shipping Verification ─────────────────────────────
            $isInternalDelivery = ($payload['shipper_rate_id'] ?? null) === 'internal';

            if ($isInternalDelivery) {
                $shippingCost = (float) StoreSetting::get('internal_delivery_cost', 0);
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

            $serviceFee = (float) \App\Models\StoreSetting::get('service_fee', 0);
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
                        $address->full_address, $address->district,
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

            // Simpan order dan kurangi stok dalam transaksi yang sama
            $order = $this->repository->createLocked($orderData, $validated['items']);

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
            // Use pessimistic locking for manual orders too
            $validated    = $this->repository->lockAndValidateItems($payload['items']);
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

            $grandTotal = max(0, $subtotal - $voucherDiscount + $shippingCost);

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

            // Use createLocked to ensure stock reduction is within the transaction
            $order = $this->repository->createLocked($orderData, $validated['items'], $creatorId);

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
        return $this->repository->updateStatus($order, $status, $note, $adminId);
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
        return $this->repository->uploadPaymentProof($order, $path);
    }

    public function updateShipping(Order $order, array $data): Order
    {
        return $this->repository->updateShipping($order, $data);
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
