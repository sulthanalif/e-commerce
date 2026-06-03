<?php

namespace App\Console\Commands;

use App\Mail\OrderCancelledMail;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AutoCancelOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:auto-cancel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically cancel pending orders that have exceeded the payment deadline (24 hours).';

    /**
     * Execute the console command.
     */
    public function handle(OrderService $orderService): void
    {
        $this->info('Starting auto-cancel process...');

        // Pending orders older than 24 hours (belum bayar sama sekali)
        // Reviewing orders older than 24 hours (upload bukti tapi admin belum konfirmasi — cancel juga)
        $expiredOrders = Order::whereIn('status', ['pending', 'reviewing'])
            ->where('created_at', '<=', now()->subHours(24))
            ->get();

        if ($expiredOrders->isEmpty()) {
            $this->info('No expired orders found.');
            return;
        }

        $this->info("Found {$expiredOrders->count()} expired orders.");

        foreach ($expiredOrders as $order) {
            try {
                $orderService->updateStatus(
                    $order,
                    'cancelled',
                    'Dibatalkan otomatis oleh sistem karena melewati batas waktu pembayaran (24 jam).'
                );

                $email = $order->user?->email ?? $order->guest_email;
                if ($email) {
                    Mail::to($email)->queue(new OrderCancelledMail($order));
                }

                $this->line("Order {$order->order_number} cancelled.");
            } catch (\Exception $e) {
                $this->error("Failed to cancel order {$order->order_number}: " . $e->getMessage());
                Log::error('AutoCancelOrders Error', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage()
                ]);
            }
        }

        $this->info('Auto-cancel process completed.');
    }
}
