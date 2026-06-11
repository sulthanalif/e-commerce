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

    public function __construct(public readonly string $orderId) {}

    public function handle(ShipperService $shipper, OrderService $orderService): void
    {
        $order = Order::with('items')->find($this->orderId);

        if (! $order || ! $order->shipper_order_id) return;

        if ($order->shipper_rate_id === 'internal' || strtolower($order->courier ?? '') === 'internal') return;

        // Skip already terminal statuses
        if (in_array($order->status, ['completed', 'cancelled'])) return;

        $detail = $shipper->getOrderDetail($order->shipper_order_id);
        if (empty($detail)) return;

        $updates = [];

        // Update AWB if not yet set
        $awb = $detail['awb_number'] ?? null;
        if ($awb && ! $order->shipper_awb) {
            $updates['shipper_awb']     = $awb;
            $updates['tracking_number'] = $awb;
        }

        // Save tracking events from Shipper
        $events = $shipper->parseTrackingEvents($detail);
        if (! empty($events)) {
            $updates['shipper_tracking_events'] = $events;
        }

        if ($updates) {
            $order->update($updates);
            $order->refresh();
        }

        $newStatus = $shipper->resolveStatusFromTracking($detail);

        if ($newStatus && $newStatus !== $order->status) {
            Log::info("Shipper sync: order {$order->order_number} {$order->status} → {$newStatus}");
            $orderService->updateStatus($order, $newStatus, 'Diperbarui otomatis dari Shipper.');
            $order->refresh();
        }

        // Keep polling until terminal status with exponential-like backoff
        // PREVENT INFINITE LOOP if queue driver is 'sync'
        if (! in_array($order->status, ['completed', 'cancelled'])) {
            if (config('queue.default') !== 'sync') {
                self::dispatch($order->id)->delay(now()->addHours(6));
            }
        }
    }
}
