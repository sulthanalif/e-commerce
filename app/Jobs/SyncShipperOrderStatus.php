<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\ShipperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncShipperOrderStatus implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $orderId) {}

    public function handle(ShipperService $shipper, OrderService $orderService): void
    {
        $order = Order::with('items')->find($this->orderId);

        if (! $order || ! $order->shipper_order_id) return;

        // Skip already terminal statuses
        if (in_array($order->status, ['completed', 'cancelled'])) return;

        $detail    = $shipper->getOrderDetail($order->shipper_order_id);
        if (empty($detail)) return;

        // Update AWB if not yet set
        $awb = $detail['awb_number'] ?? null;
        if ($awb && ! $order->shipper_awb) {
            $order->update(['shipper_awb' => $awb, 'tracking_number' => $awb]);
        }

        $newStatus = $shipper->resolveStatusFromTracking($detail);

        if ($newStatus && $newStatus !== $order->status) {
            Log::info("Shipper sync: order {$order->order_number} {$order->status} → {$newStatus}");
            $orderService->updateStatus($order, $newStatus, 'Diperbarui otomatis dari Shipper.');
        }
    }
}
