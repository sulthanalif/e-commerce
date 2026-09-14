<?php

namespace App\Http\Controllers;

use App\Jobs\SyncShipperOrderStatus;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShipperWebhookController extends Controller
{
    /**
     * Callback status pengiriman dari Shipper.
     *
     * ponytail: SELALU balas 200. Shipper mem-ping endpoint ini saat registrasi webhook di
     * dashboard dan menolak URL yang membalas non-2xx ("endpoint tidak mendukung"). Balasan
     * error juga memicu retry yang tidak ada gunanya — payload yang tidak dikenal cukup dicatat.
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        // Shipper (dashboard baru) mengirim ID order di tracking_id, bukan order_id —
        // order_id adalah object ID internal mereka. external_id = order_number kita.
        $shipperOrderId = $payload['tracking_id'] ?? $payload['order_id'] ?? null;
        $externalId     = $payload['external_id'] ?? null;

        Log::info('Shipper webhook received', [
            'shipper_order_id' => $shipperOrderId,
            'external_id'      => $externalId,
            'payload'          => $payload,
        ]);

        if (! $shipperOrderId && ! $externalId) {
            // Ping verifikasi dari dashboard Shipper, atau payload yang belum dikenal.
            return response()->json(['message' => 'OK']);
        }

        $order = Order::query()
            ->when($shipperOrderId, fn ($q) => $q->orWhere('shipper_order_id', $shipperOrderId))
            ->when($externalId, fn ($q) => $q->orWhere('order_number', $externalId))
            ->first();

        if (! $order) {
            Log::warning('Shipper webhook: order not found', [
                'shipper_order_id' => $shipperOrderId,
                'external_id'      => $externalId,
            ]);
            return response()->json(['message' => 'OK']);
        }

        if (! in_array($order->status, ['completed', 'cancelled'])) {
            SyncShipperOrderStatus::dispatch($order->id);
        }

        return response()->json(['message' => 'OK']);
    }
}
