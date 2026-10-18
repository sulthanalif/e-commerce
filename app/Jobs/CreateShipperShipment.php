<?php

namespace App\Jobs;

use App\Jobs\SyncShipperOrderStatus;
use App\Models\Order;
use App\Services\ShipperService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CreateShipperShipment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(private string $orderId)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(ShipperService $shipper): void
    {
        $order = Order::find($this->orderId);

        // Dibatalkan saat job masih antre → jangan buat shipment untuk order yang sudah batal.
        if (!$order || $order->shipper_order_id || $order->status === 'cancelled') {
            return;
        }

        if ($order->shipper_rate_id === 'internal' || strtolower($order->courier ?? '') === 'internal') {
            Log::info('Skipping Shipper: order uses internal delivery', ['order' => $order->order_number]);
            return;
        }

        $order->load('items', 'address');
        
        Log::info('Background job: Creating Shipper shipment', ['order' => $order->order_number]);
        
        $result = $shipper->createOrderForOrder($order);

        if ($result['success']) {
            $order->update([
                'shipper_order_id' => $result['order_id'],
                'shipper_awb'      => $result['awb'] ?? null,
                'tracking_number'  => $result['awb'] ?? $order->tracking_number,
            ]);
            Log::info('Background job: Shipper shipment created successfully', ['order' => $order->order_number, 'id' => $result['order_id']]);

            // Start automatic polling so status auto-transitions (processing → shipping → completed)
            SyncShipperOrderStatus::dispatch($order->id)->delay(now()->addHours(2));
        } else {
            Log::warning('Background job: Shipper createOrderForOrder failed', [
                'order' => $order->order_number,
                'reason' => $result['message']
            ]);
        }
    }
}
