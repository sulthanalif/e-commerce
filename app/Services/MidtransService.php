<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    public function configure(): void
    {
        \Midtrans\Config::$serverKey    = $this->serverKey();
        \Midtrans\Config::$clientKey    = $this->clientKey();
        \Midtrans\Config::$isProduction = $this->isProduction();
        \Midtrans\Config::$isSanitized  = true;
        \Midtrans\Config::$is3ds        = true;
    }

    public function createSnapToken(Order $order, ?string $midtransOrderId = null): ?string
    {
        try {
            $this->configure();

            $items    = $this->buildItemDetails($order);
            $orderUrl = route('orders.show-user', $order->order_number);

            $params = [
                'transaction_details' => [
                    'order_id'     => $midtransOrderId ?? $order->order_number,
                    'gross_amount' => (int) round($order->grand_total),
                ],
                'customer_details' => [
                    'first_name' => $order->receiver_name ?? $order->user?->name ?? 'Customer',
                    'email'      => $order->user?->email ?? $order->guest_email ?? '',
                    'phone'      => $order->receiver_phone ?? '',
                ],
                'item_details' => $items,
                'callbacks'    => [
                    'finish' => $orderUrl,
                    'error'  => $orderUrl,
                    'pending'=> $orderUrl,
                ],
            ];

            $enabledPayments = $this->enabledPayments();
            if (! empty($enabledPayments)) {
                $params['enabled_payments'] = $enabledPayments;
            }

            return \Midtrans\Snap::getSnapToken($params);
        } catch (\Exception $e) {
            Log::error('Midtrans createSnapToken failed', [
                'order'  => $order->order_number,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function verifySignature(array $payload): bool
    {
        $orderId     = $payload['order_id'] ?? '';
        $statusCode  = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $serverKey   = $this->serverKey();
        $expected    = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $payload['signature_key'] ?? '');
    }

    public function resolvePaymentLabel(array $payload): string
    {
        $type  = $payload['payment_type'] ?? '';
        $store = strtolower($payload['store'] ?? '');

        switch ($type) {
            case 'bank_transfer':
                $bank = '';
                if (! empty($payload['va_numbers']) && is_array($payload['va_numbers'])) {
                    $bank = strtoupper($payload['va_numbers'][0]['bank'] ?? '');
                } elseif (! empty($payload['permata_va_number'])) {
                    $bank = 'Permata';
                }
                return $bank ? "Midtrans - VA {$bank}" : 'Midtrans - Virtual Account';

            case 'echannel':
                return 'Midtrans - VA Mandiri';

            case 'qris':
                $acquirer = ucfirst(strtolower($payload['acquirer'] ?? ''));
                return $acquirer ? "Midtrans - QRIS ({$acquirer})" : 'Midtrans - QRIS';

            case 'gopay':
                return 'Midtrans - GoPay';

            case 'shopeepay':
                return 'Midtrans - ShopeePay';

            case 'credit_card':
                return 'Midtrans - Kartu Kredit';

            case 'cstore':
                if ($store === 'indomaret') return 'Midtrans - Indomaret';
                if ($store === 'alfamart')  return 'Midtrans - Alfamart';
                return 'Midtrans - Minimarket';

            case 'akulaku':
                return 'Midtrans - Akulaku';

            case 'kredivo':
                return 'Midtrans - Kredivo';

            case 'dana':
                return 'Midtrans - DANA';

            case 'ovo':
                return 'Midtrans - OVO';

            case 'linkaja':
                return 'Midtrans - LinkAja';

            case 'uob_ezpay':
                return 'Midtrans - UOB EZPay';

            case 'other_va':
                return 'Midtrans - Virtual Account';

            default:
                return 'Midtrans';
        }
    }

    public function resolveLocalStatus(array $payload): string
    {
        $txStatus    = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';

        if ($txStatus === 'capture') {
            return $fraudStatus === 'accept' ? 'paid' : 'pending';
        }
        if ($txStatus === 'settlement') {
            return 'paid';
        }
        if ($txStatus === 'pending') {
            return 'pending';
        }
        if (in_array($txStatus, ['deny', 'cancel', 'expire', 'failure'])) {
            return 'cancelled';
        }
        if (in_array($txStatus, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'])) {
            return 'refunded';
        }

        return 'pending';
    }

    public function testConnection(): array
    {
        try {
            $this->configure();

            if (! $this->serverKey()) {
                return ['success' => false, 'message' => 'Server Key belum dikonfigurasi.'];
            }

            // Panggil status endpoint dengan order ID dummy.
            // Jika key valid → Midtrans balas 404 "Transaction doesn't exist" (lempar exception).
            // Jika key salah → Midtrans balas 401 "Access denied" (lempar exception).
            \Midtrans\Transaction::status('JP_PING_' . time());

            return ['success' => true, 'message' => 'Koneksi berhasil. API Key valid.'];
        } catch (\Exception $e) {
            $msg = $e->getMessage();

            if (str_contains($msg, '404') || str_contains(strtolower($msg), "doesn't exist") || str_contains(strtolower($msg), 'not found')) {
                return ['success' => true, 'message' => 'Koneksi ke Midtrans berhasil. API Key valid.'];
            }

            if (str_contains($msg, '401') || str_contains(strtolower($msg), 'unauthorized') || str_contains(strtolower($msg), 'access denied')) {
                return ['success' => false, 'message' => 'API Key tidak valid. Periksa Server Key kamu.'];
            }

            return ['success' => false, 'message' => 'Gagal terhubung ke Midtrans: ' . $msg];
        }
    }

    /** Default midtrans supaya perilaku lama tidak berubah sampai superadmin memilih gateway lain. */
    public function isEnabled(): bool
    {
        return StoreSetting::get('payment_gateway', 'midtrans') === 'midtrans';
    }

    public function clientKey(): string
    {
        return env('MIDTRANS_CLIENT_KEY', '') ?: (StoreSetting::get('midtrans_client_key') ?? '');
    }

    public function isProduction(): bool
    {
        $env = env('MIDTRANS_ENVIRONMENT', '') ?: (StoreSetting::get('midtrans_environment') ?? 'sandbox');
        return $env === 'production';
    }

    public function merchantId(): string
    {
        return StoreSetting::get('midtrans_merchant_id') ?? '';
    }

    private function serverKey(): string
    {
        return env('MIDTRANS_SERVER_KEY', '') ?: (StoreSetting::get('midtrans_server_key') ?? '');
    }

    public function enabledPayments(): array
    {
        $raw = StoreSetting::get('midtrans_enabled_payments', '[]');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Metode yang harus tetap pakai Snap popup (tokenisasi kartu / redirect paylater).
     */
    public function isSnapOnlyMethod(string $methodCode): bool
    {
        return in_array($methodCode, ['credit_card', 'akulaku', 'kredivo']);
    }

    /**
     * Buat Snap token untuk metode tertentu (credit_card, akulaku, kredivo).
     * Snap token dibatasi hanya ke methodCode tersebut.
     */
    public function createSnapTokenForMethod(Order $order, string $methodCode, ?string $midtransOrderId = null): ?string
    {
        try {
            $this->configure();

            $items = $this->buildItemDetails($order);
            $orderUrl = route('orders.show-user', $order->order_number);

            $params = [
                'transaction_details' => [
                    'order_id'     => $midtransOrderId ?? $order->order_number,
                    'gross_amount' => (int) round($order->grand_total),
                ],
                'customer_details' => [
                    'first_name' => $order->receiver_name ?? $order->user?->name ?? 'Customer',
                    'email'      => $order->user?->email ?? $order->guest_email ?? '',
                    'phone'      => $order->receiver_phone ?? '',
                ],
                'item_details'     => $items,
                'enabled_payments' => [$methodCode],
                'callbacks'        => [
                    'finish'  => $orderUrl,
                    'error'   => $orderUrl,
                    'pending' => $orderUrl,
                ],
            ];

            return \Midtrans\Snap::getSnapToken($params);
        } catch (\Exception $e) {
            Log::error('Midtrans createSnapTokenForMethod failed', [
                'order'  => $order->order_number,
                'method' => $methodCode,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Buat Core API charge untuk metode VA, QRIS, e-wallet, minimarket.
     * Mengembalikan array detail pembayaran (VA number, QR code URL, dsb.) atau null jika gagal.
     * @throws \InvalidArgumentException jika metode tidak diizinkan untuk nominal ini
     */
    public function createCoreCharge(Order $order, string $methodCode, ?string $midtransOrderId = null): ?array
    {
        // QRIS dibatasi maksimal Rp 10.000.000 per transaksi (BI PADG No.24/1/PADG/2022)
        if ($methodCode === 'qris' && (float) $order->grand_total > 10_000_000) {
            throw new \InvalidArgumentException('QRIS tidak dapat digunakan untuk transaksi di atas Rp 10.000.000 sesuai ketentuan Bank Indonesia.');
        }

        try {
            $this->configure();

            $items    = $this->buildItemDetails($order);
            $orderId  = $midtransOrderId ?? $order->order_number;

            $baseParams = [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => (int) round($order->grand_total),
                ],
                'customer_details' => [
                    'first_name' => $order->receiver_name ?? $order->user?->name ?? 'Customer',
                    'email'      => $order->user?->email ?? $order->guest_email ?? '',
                    'phone'      => $order->receiver_phone ?? '',
                ],
                'item_details' => $items,
            ];

            $paymentParams = $this->buildCorePaymentParams($methodCode);
            if ($paymentParams === null) {
                return null;
            }

            $params  = array_merge($baseParams, $paymentParams);
            $result  = \Midtrans\CoreApi::charge($params);
            $response = json_decode(json_encode($result), true);

            return $this->parseCoreChargeResponse($methodCode, $response);
        } catch (\Exception $e) {
            Log::error('Midtrans createCoreCharge failed', [
                'order'  => $order->order_number,
                'method' => $methodCode,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function buildItemDetails(Order $order): array
    {
        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'id'       => $item->id,
                'price'    => (int) round($item->price_at_purchase),
                'quantity' => (int) $item->quantity,
                'name'     => mb_substr($item->product_name, 0, 50),
            ];
        }

        if ((float) $order->shipping_cost > 0) {
            $items[] = [
                'id'       => 'shipping',
                'price'    => (int) round($order->shipping_cost),
                'quantity' => 1,
                'name'     => 'Ongkos Kirim',
            ];
        }

        if ((float) $order->voucher_discount > 0) {
            $items[] = [
                'id'       => 'voucher-discount',
                'price'    => -(int) round($order->voucher_discount),
                'quantity' => 1,
                'name'     => 'Diskon Voucher',
            ];
        }

        if ((float) $order->service_fee > 0) {
            $items[] = [
                'id'       => 'service-fee',
                'price'    => (int) round($order->service_fee),
                'quantity' => 1,
                'name'     => 'Biaya Layanan',
            ];
        }

        return $items;
    }

    private function buildCorePaymentParams(string $methodCode): ?array
    {
        $bankMap = [
            'bca_va'     => 'bca',
            'bni_va'     => 'bni',
            'bri_va'     => 'bri',
            'cimb_va'    => 'cimb',
            'permata_va' => 'permata',
        ];

        if (isset($bankMap[$methodCode])) {
            return [
                'payment_type'  => 'bank_transfer',
                'bank_transfer' => ['bank' => $bankMap[$methodCode]],
            ];
        }

        if ($methodCode === 'other_va') {
            return [
                'payment_type'  => 'bank_transfer',
                'bank_transfer' => ['bank' => 'bni'],
            ];
        }

        if ($methodCode === 'qris') {
            return ['payment_type' => 'qris'];
        }

        if ($methodCode === 'gopay') {
            return [
                'payment_type' => 'gopay',
                'gopay'        => ['enable_callback' => false, 'callback_url' => ''],
            ];
        }

        if ($methodCode === 'shopeepay') {
            return [
                'payment_type' => 'shopeepay',
                'shopeepay'    => ['callback_url' => ''],
            ];
        }

        if ($methodCode === 'indomaret') {
            return [
                'payment_type' => 'cstore',
                'cstore'       => ['store' => 'Indomaret'],
            ];
        }

        if ($methodCode === 'alfamart') {
            return [
                'payment_type' => 'cstore',
                'cstore'       => ['store' => 'Alfamart'],
            ];
        }

        return null;
    }

    private function parseCoreChargeResponse(string $methodCode, array $response): array
    {
        $details = [
            'method_code'    => $methodCode,
            'transaction_id' => $response['transaction_id'] ?? null,
            'expiry_time'    => $response['expiry_time'] ?? null,
        ];

        $vaMethodCodes = ['bca_va', 'bni_va', 'bri_va', 'cimb_va', 'permata_va', 'other_va'];

        if (in_array($methodCode, $vaMethodCodes)) {
            $details['type'] = 'bank_transfer';
            if (! empty($response['va_numbers'][0])) {
                $details['bank']      = strtolower($response['va_numbers'][0]['bank'] ?? '');
                $details['va_number'] = $response['va_numbers'][0]['va_number'] ?? '';
            } elseif (! empty($response['permata_va_number'])) {
                $details['bank']      = 'permata';
                $details['va_number'] = $response['permata_va_number'];
            }
        } elseif ($methodCode === 'qris') {
            $details['type']      = 'qris';
            $details['acquirer']  = $response['acquirer'] ?? '';
            $details['qr_string'] = $response['qr_string'] ?? null;
            foreach (($response['actions'] ?? []) as $action) {
                if ($action['name'] === 'generate-qr-code') {
                    $details['qr_code_url'] = $action['url'];       // v1: butuh server-key auth
                } elseif ($action['name'] === 'generate-qr-code-v2') {
                    $details['qr_direct_url'] = $action['url'];     // v2: publicly accessible
                }
            }
        } elseif (in_array($methodCode, ['gopay', 'shopeepay'])) {
            $details['type'] = $methodCode;
            foreach (($response['actions'] ?? []) as $action) {
                if ($action['name'] === 'generate-qr-code') {
                    $details['qr_code_url'] = $action['url'];       // v1: butuh server-key auth
                } elseif ($action['name'] === 'generate-qr-code-v2') {
                    $details['qr_direct_url'] = $action['url'];     // v2: publicly accessible
                } elseif ($action['name'] === 'deeplink-redirect') {
                    $details['deeplink_url'] = $action['url'];
                }
            }
        } elseif (in_array($methodCode, ['indomaret', 'alfamart'])) {
            $details['type']         = 'cstore';
            $details['store']        = ucfirst($methodCode);
            $details['payment_code'] = $response['payment_code'] ?? '';
        }

        return $details;
    }
}
