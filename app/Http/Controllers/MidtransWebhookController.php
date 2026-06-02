<?php

namespace App\Http\Controllers;

use App\Mail\PaymentConfirmedMail;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private MidtransService $midtrans,
        private OrderService    $orderService,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('Midtrans webhook received', [
            'order_id' => $payload['order_id'] ?? null,
            'status'   => $payload['transaction_status'] ?? null,
        ]);

        if (! $this->midtrans->verifySignature($payload)) {
            Log::warning('Midtrans webhook signature invalid', ['order_id' => $payload['order_id'] ?? null]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $midtransOrderId = $payload['order_id'] ?? '';

        // Cari order: pertama coba exact match, lalu strip suffix timestamp (misal "ORD-xxx-1717401234")
        $order = Order::where('order_number', $midtransOrderId)->first()
            ?? Order::where('order_number', preg_replace('/-\d{9,11}$/', '', $midtransOrderId))->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $order->update([
            'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
            'midtrans_payment_type'   => $payload['payment_type'] ?? null,
        ]);

        $localStatus = $this->midtrans->resolveLocalStatus($payload);

        if ($localStatus === 'paid' && in_array($order->status, ['pending', 'reviewing'])) {
            $order->update(['payment_method' => $this->midtrans->resolvePaymentLabel($payload)]);
            $this->orderService->updateStatus($order, 'paid', 'Pembayaran dikonfirmasi otomatis via Midtrans.');

            $email = $order->user?->email ?? $order->guest_email;
            if ($email) {
                Mail::to($email)->queue(new PaymentConfirmedMail($order));
            }
        } elseif ($localStatus === 'cancelled' && in_array($order->status, ['pending', 'reviewing'])) {
            $this->orderService->updateStatus($order, 'cancelled', 'Pembayaran dibatalkan/kadaluarsa via Midtrans.');
        }

        return response()->json(['message' => 'OK']);
    }
}
