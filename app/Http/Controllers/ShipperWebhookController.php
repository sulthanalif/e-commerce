<?php

namespace App\Http\Controllers;

use App\Jobs\SyncShipperOrderStatus;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShipperWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        $shipperOrderId = $payload['order_id'] ?? null;

        Log::info('Shipper webhook received', [
            'shipper_order_id' => $shipperOrderId,
            'payload'          => $payload,
        ]);

        if (! $shipperOrderId) {
            return response()->json(['message' => 'Missing order_id'], 400);
        }

        $order = Order::where('shipper_order_id', $shipperOrderId)->first();

        if (! $order) {
            Log::warning('Shipper webhook: order not found', ['shipper_order_id' => $shipperOrderId]);
            return response()->json(['message' => 'Order not found'], 404);
        }

        if (in_array($order->status, ['completed', 'cancelled'])) {
            return response()->json(['message' => 'OK']);
        }

        SyncShipperOrderStatus::dispatch($order->id);

        return response()->json(['message' => 'OK']);
    }
}
