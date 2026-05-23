<?php

namespace App\Console\Commands;

use App\Jobs\SyncShipperOrderStatus;
use App\Models\Order;
use Illuminate\Console\Command;

class SyncShipperOrders extends Command
{
    protected $signature   = 'shipper:sync';
    protected $description = 'Sync order statuses from Shipper API for all active shipments';

    public function handle(): void
    {
        $orders = Order::whereNotNull('shipper_order_id')
            ->whereIn('status', ['processing', 'shipping'])
            ->pluck('id');

        if ($orders->isEmpty()) {
            $this->info('No active Shipper orders to sync.');
            return;
        }

        foreach ($orders as $orderId) {
            SyncShipperOrderStatus::dispatch($orderId);
        }

        $this->info("Dispatched sync jobs for {$orders->count()} order(s).");
    }
}
