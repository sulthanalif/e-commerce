<?php

namespace App\Services;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\Order;
use App\Models\ProductSku;
use App\Models\VoucherUsage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private OrderRepositoryInterface $repository,
        private VoucherService           $voucherService,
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

            // Slot 1: product discount voucher
            $voucherId       = null;
            $voucherCode     = null;
            $voucherDiscount = 0;

            if (! empty($payload['voucher_code'])) {
                // Gunakan mode lock=true agar kuota voucher tidak overused saat serbuan (Flash Sale)
                $result = $this->voucherService->validate($payload['voucher_code'], $subtotal, $userId, $cartItems, true);
                if ($result['valid'] && $result['voucher']->type === 'product_discount') {
                    $voucher         = $result['voucher'];
                    $voucherDiscount = $voucher->calculateDiscount($subtotal);
                    $voucherId       = $voucher->id;
                    $voucherCode     = $voucher->code;
                } else {
                    throw new \Exception($result['message']);
                }
            }

            // Slot 2: shipping discount voucher
            $shippingVoucherId   = null;
            $shippingVoucherCode = null;

            if (! empty($payload['shipping_voucher_code'])) {
                $result = $this->voucherService->validate($payload['shipping_voucher_code'], $subtotal, $userId, $cartItems, true);
                if ($result['valid'] && $result['voucher']->type === 'shipping_discount') {
                    $shippingVoucher     = $result['voucher'];
                    $shippingVoucherId   = $shippingVoucher->id;
                    $shippingVoucherCode = $shippingVoucher->code;
                    $shippingCost        = 0;
                } else {
                    throw new \Exception($result['message']);
                }
            }

            $grandTotal = max(0, $subtotal - $voucherDiscount + $shippingCost);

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
                'shipping_voucher_id'   => $shippingVoucherId,
                'shipping_voucher_code' => $shippingVoucherCode,
                'total_product_price' => $subtotal,
                'shipping_cost'       => $shippingCost,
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
                    'discount_applied'=> 0,
                ]);
                \App\Models\Voucher::where('id', $shippingVoucherId)->increment('used_count');
            }

            return $order;
        });
    }

    public function createManualOrder(array $payload, string $creatorId): Order
    {
        $validated    = $this->validateAndPriceItems($payload['items']);
        $subtotal     = $validated['subtotal'];
        $shippingCost = (float) ($payload['shipping_cost'] ?? 0);

        $voucherId       = null;
        $voucherCode     = null;
        $voucherDiscount = 0;

        if (! empty($payload['voucher_code'])) {
            $result = $this->voucherService->validate($payload['voucher_code'], $subtotal, null);
            if ($result['valid'] && $result['voucher']->type === 'product_discount') {
                $voucher         = $result['voucher'];
                $voucherDiscount = $voucher->calculateDiscount($subtotal);
                $voucherId       = $voucher->id;
                $voucherCode     = $voucher->code;
            }
        }

        $grandTotal = max(0, $subtotal - $voucherDiscount + $shippingCost);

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
            'user_id'                     => null,
            'sales_id'                    => $payload['sales_id'] ?? null,
            'guest_email'                 => $payload['customer_email'] ?? null,
            'address_id'                  => null,
            'voucher_id'                  => $voucherId,
            'voucher_code'                => $voucherCode,
            'voucher_discount'            => $voucherDiscount,
            'shipping_voucher_id'         => null,
            'shipping_voucher_code'       => null,
            'total_product_price'         => $subtotal,
            'shipping_cost'               => $shippingCost,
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

        $order = $this->repository->create($orderData, $validated['items']);

        if ($voucherId) {
            VoucherUsage::create([
                'voucher_id'       => $voucherId,
                'user_id'          => null,
                'order_id'         => $order->id,
                'discount_applied' => $voucherDiscount,
            ]);
            $order->voucher()->increment('used_count');
        }

        return $order;
    }

    public function updateStatus(Order $order, string $status, ?string $note = null, ?string $adminId = null): Order
    {
        return $this->repository->updateStatus($order, $status, $note, $adminId);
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

    private function validateAndPriceItems(array $cartItems): array
    {
        $items    = [];
        $subtotal = 0;

        foreach ($cartItems as $cartItem) {
            $sku = ProductSku::with('product.images')->findOrFail($cartItem['sku_id']);

            if ($sku->stock < $cartItem['qty']) {
                throw new \Exception("Stok produk \"{$sku->product->name}\" tidak mencukupi. Tersedia: {$sku->stock}.");
            }

            $price    = (float) $sku->price;
            $subtotal += $price * $cartItem['qty'];

            $imagePath = $sku->product->images->first()?->image_path;
            $items[] = [
                'sku_id'   => $sku->id,
                'sku_code' => $sku->sku_code,
                'qty'      => $cartItem['qty'],
                'price'    => $price,
                'name'     => $sku->product->name,
                'image'    => $imagePath ? '/storage/' . $imagePath : null,
            ];
        }

        return ['items' => $items, 'subtotal' => $subtotal];
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-' . strtoupper(Str::random(8));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
