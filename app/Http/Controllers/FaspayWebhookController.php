<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\FaspayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FaspayWebhookController extends Controller
{
    public function __construct(private FaspayService $faspay) {}

    /**
     * Payment Notification Faspay. Faspay mengirim ulang hingga 3 kali kalau balasan bukan
     * response_code 00, jadi order tidak ditemukan / transaksi lama tetap dibalas 00 (sudah
     * ditangani, tidak perlu dikirim ulang); hanya signature salah yang dibalas gagal.
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $this->payload($request);
        $billNo  = (string) ($payload['bill_no'] ?? '');

        Log::info('Faspay notification received', [
            'bill_no' => $billNo,
            'trx_id'  => $payload['trx_id'] ?? null,
            'status'  => $payload['payment_status_code'] ?? null,
            'channel' => $payload['payment_channel'] ?? null,
        ]);

        if (! $this->faspay->verifyNotification($payload)) {
            Log::warning('Faspay notification signature invalid', ['bill_no' => $billNo]);
            return $this->reply($payload, '01', 'Invalid signature', 403);
        }

        $order = Order::where('faspay_bill_no', $billNo)->first();
        if (! $order) {
            Log::warning('Faspay notification: order tidak ditemukan', ['bill_no' => $billNo]);
            return $this->reply($payload, '00', 'Success');
        }

        $this->faspay->applyPaymentStatus(
            $order,
            $billNo,
            $payload['payment_status_code'] ?? null,
            $payload['payment_channel'] ?? null,
            $payload['trx_id'] ?? null,
        );

        return $this->reply($payload, '00', 'Success');
    }

    /** Dokumentasi Faspay memberi contoh notifikasi dalam JSON dan XML. */
    private function payload(Request $request): array
    {
        $raw = trim($request->getContent());
        if (str_starts_with($raw, '<')) {
            $xml = @simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
            return $xml ? array_map('strval', (array) $xml) : [];
        }
        // Faspay bisa mengirim JSON tanpa header application/json, jadi $request->all() kosong.
        if (str_starts_with($raw, '{')) {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                return $json;
            }
        }
        if (! $request->filled('bill_no')) {
            Log::warning('Faspay notification tidak terbaca', [
                'content_type' => $request->header('Content-Type'),
                'body'         => mb_substr($raw, 0, 1000),
            ]);
        }
        return $request->all();
    }

    private function reply(array $payload, string $code, string $desc, int $status = 200): JsonResponse
    {
        return response()->json([
            'response'      => 'Payment Notification',
            'trx_id'        => $payload['trx_id'] ?? '',
            'merchant_id'   => $payload['merchant_id'] ?? '',
            'merchant'      => $payload['merchant'] ?? '',
            'bill_no'       => $payload['bill_no'] ?? '',
            'response_code' => $code,
            'response_desc' => $desc,
            'response_date' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ], $status);
    }
}
