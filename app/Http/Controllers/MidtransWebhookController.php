<?php

namespace App\Http\Controllers;

use App\Mail\PaymentConfirmedMail;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $localStatus = $this->midtrans->resolveLocalStatus($payload);

        // Hanya proses webhook dari transaksi Midtrans yang AKTIF (midtrans_order_id sekarang).
        // Jika midtrans_order_id null (pesanan sudah ganti ke bank transfer) atau ID tidak cocok
        // (pesanan sudah ganti ke transaksi Midtrans baru), abaikan webhook ini sepenuhnya.
        // Ini mencegah transaksi lama yang di-expire/cancel — atau bahkan yang sempat terbayar
        // setelah user ganti metode — dari mengubah status order secara tidak sengaja.
        $currentMidtransId    = $order->midtrans_order_id;
        $isCurrentTransaction = $currentMidtransId !== null && $midtransOrderId === $currentMidtransId;
        if (! $isCurrentTransaction) {
            Log::info('Midtrans webhook: skip transaksi bukan yang aktif', [
                'webhook_order_id'    => $midtransOrderId,
                'current_midtrans_id' => $currentMidtransId,
                'order_number'        => $order->order_number,
                'local_status'        => $localStatus,
            ]);
            return response()->json(['message' => 'OK']);
        }

        // Update metadata transaksi hanya untuk transaksi aktif.
        $order->update([
            'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
            'midtrans_payment_type'   => $payload['payment_type'] ?? null,
        ]);

        $shouldSendPaidEmail = false;

        DB::transaction(function () use ($order, $localStatus, $payload, &$shouldSendPaidEmail) {
            $locked = Order::lockForUpdate()->find($order->id);
            if (! $locked) return;

            if ($localStatus === 'paid' && in_array($locked->status, ['pending', 'reviewing'])) {
                $locked->update(['payment_method' => $this->midtrans->resolvePaymentLabel($payload)]);
                $this->orderService->updateStatus($locked, 'paid', 'Pembayaran dikonfirmasi otomatis via Midtrans.');
                $shouldSendPaidEmail = true;
            } elseif ($localStatus === 'cancelled' && in_array($locked->status, ['pending', 'reviewing'])) {
                $this->orderService->updateStatus($locked, 'cancelled', 'Pembayaran dibatalkan/kadaluarsa via Midtrans.');
            } elseif ($localStatus === 'refunded') {
                Log::warning('Midtrans refund/chargeback notification received', [
                    'order_id'          => $locked->id,
                    'order_number'      => $locked->order_number,
                    'order_status'      => $locked->status,
                    'transaction_status'=> $payload['transaction_status'] ?? null,
                    'transaction_id'    => $payload['transaction_id'] ?? null,
                ]);
            }
        });

        if ($shouldSendPaidEmail) {
            $email = $order->user?->email ?? $order->guest_email;
            if ($email) {
                Mail::to($email)->queue(new PaymentConfirmedMail($order));
            }
        }

        return response()->json(['message' => 'OK']);
    }
}
