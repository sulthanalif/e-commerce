<?php

namespace App\Repositories;

use App\Interfaces\OrderRepositoryInterface;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductSku;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderRepository implements OrderRepositoryInterface
{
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

    public function create(array $data, array $items): Order
    {
        return DB::transaction(function () use ($data, $items) {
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
                ]);

                ProductSku::where('id', $item['sku_id'])->decrement('stock', $item['qty']);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status'   => 'pending',
                'note'     => 'Pesanan berhasil dibuat.',
            ]);

            return $order->fresh(['items']);
        });
    }

    public function lockAndValidateItems(array $cartItems): array
    {
        $items    = [];
        $subtotal = 0;

        foreach ($cartItems as $cartItem) {
            // lockForUpdate forces concurrent requests to wait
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

            // Calculate price based on potential automatic discount
            $basePrice  = (float) $sku->price;
            $discItem   = $sku->discountItems->first();
            $finalPrice = $basePrice;
            $appliedDiscountItemId = null;

            if ($discItem) {
                // Enforce max_qty limit if set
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

    public function createLocked(array $data, array $items, ?string $creatorId = null): Order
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

    public function updateStatus(Order $order, string $status, ?string $note, ?string $adminId): Order
    {
        // Re-fetch status di dalam transaksi untuk hindari race condition duplicate update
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
                // Restore Product Stock
                foreach ($order->items as $item) {
                    ProductSku::where('id', $item->product_sku_id)->increment('stock', $item->quantity);
                }

                // Restore Vouchers (increment quota back)
                if ($order->voucher_id) {
                    \App\Models\Voucher::where('id', $order->voucher_id)->where('used_count', '>', 0)->decrement('used_count');
                }
                if ($order->shipping_voucher_id) {
                    \App\Models\Voucher::where('id', $order->shipping_voucher_id)->where('used_count', '>', 0)->decrement('used_count');
                }

                // Remove Voucher Usage records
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

            // Berikan poin loyalitas saat order baru saja menjadi 'completed'
            if ($status === 'completed' && ! $wasCompleted) {
                app(\App\Services\PointService::class)->awardForCompletedOrder($order->fresh());
            }

            return $order->fresh();
        });
    }

    public function uploadPaymentProof(Order $order, string $path): Order
    {
        $order->update(['payment_proof' => $path]);
        return $order->fresh();
    }

    public function updateShipping(Order $order, array $data): Order
    {
        $order->update($data);
        return $order->fresh();
    }
}
