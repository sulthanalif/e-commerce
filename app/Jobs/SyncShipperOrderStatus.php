<?php

namespace App\Jobs;

use App\Mail\OrderCompletedMail;
use App\Mail\OrderShippedMail;
use App\Models\AffiliateCommission;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ShipperService;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Unik per order sampai mulai diproses: webhook Shipper tidak bertanda tangan, jadi banjir
 * webhook palsu untuk satu order hanya menghasilkan satu job antre, bukan ribuan panggilan API.
 * Webhook yang datang saat job sedang jalan tetap boleh mengantre lagi.
 */
class SyncShipperOrderStatus implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 600;

    public function __construct(public readonly string $orderId) {}

    public function uniqueId(): string
    {
        return $this->orderId;
    }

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
            $prevStatus = $order->status;

            // Prevent skipping shipping: processing → completed must pass through shipping
            $statuses = ($prevStatus === 'processing' && $newStatus === 'completed')
                ? ['shipping', 'completed']
                : [$newStatus];

            $email = $order->user?->email ?? $order->guest_email;

            foreach ($statuses as $status) {
                Log::info("Shipper sync: order {$order->order_number} → {$status}");
                $orderService->updateStatus($order, $status, 'Diperbarui otomatis dari Shipper.');
                $order->refresh();

                if ($email) {
                    match ($status) {
                        'shipping'  => Mail::to($email)->queue(new OrderShippedMail($order)),
                        'completed' => Mail::to($email)->queue(new OrderCompletedMail($order)),
                        default     => null,
                    };
                }

                if ($status === 'completed' && $order->affiliate_id) {
                    $orderService->createAffiliateCommissionIfEligible($order);
                }
            }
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
