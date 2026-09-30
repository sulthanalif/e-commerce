<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Faspay Xpress v4: pembeli memilih metode bayar di halaman Faspay.
 * https://docs.faspay.co.id/merchant-integration/api-reference-1/xpress/xpress-version-4
 *
 * Status akhir hanya dari Payment Notification (webhook) atau Inquiry Payment Status —
 * jangan dari return URL (ditegaskan dokumentasi Faspay).
 */
class FaspayService
{
    public const SANDBOX_XPRESS_URL = 'https://xpress-sandbox.faspay.co.id/v4/post';
    public const SANDBOX_DEBIT_URL  = 'https://debit-sandbox.faspay.co.id';

    /** Kode payment channel Faspay (reference/payment-channel-code). */
    public const CHANNELS = [
        '702' => 'BCA Virtual Account',
        '800' => 'BRI Virtual Account',
        '801' => 'BNI Virtual Account',
        '802' => 'Mandiri Virtual Account',
        '402' => 'Permata Virtual Account',
        '408' => 'Maybank Virtual Account',
        '818' => 'Sinarmas Virtual Account',
        '825' => 'CIMB Virtual Account',
        '723' => 'BSI Virtual Account',
        '837' => 'BTN Virtual Account',
        '711' => 'ShopeePay QRIS',
        '713' => 'ShopeePay App',
        '812' => 'OVO',
        '819' => 'DANA',
        '302' => 'LinkAja',
        '716' => 'LinkAja App',
        '704' => 'BCA Sakuku',
        '706' => 'Indomaret',
        '707' => 'Alfagroup',
        '709' => 'Kredivo',
        '807' => 'Akulaku',
        '820' => 'Indodana',
        '405' => 'BCA KlikPay',
        '404' => 'KlikBCA',
        '401' => 'BRI e-Pay',
        '400' => 'BRI Mocash',
        '700' => 'OctoClicks',
        '701' => 'Danamon Online Banking',
        '814' => 'Maybank2U',
        '810' => 'B-Secure (Kartu Kredit)',
        '410' => 'UNIcount',
    ];

    /** Channel yang nomor VA / kode bayarnya ditampilkan di website; sisanya diarahkan ke halaman Faspay. */
    public const IN_PAGE_GROUPS = ['va', 'retail'];

    /** Kelompok channel untuk pemilih metode di checkout (sama dengan grup Midtrans). */
    public static function channelGroup(string $code): string
    {
        return match (true) {
            in_array($code, ['702', '800', '801', '802', '402', '408', '818', '825', '723', '837'], true) => 'va',
            in_array($code, ['711', '713', '812', '819', '302', '716', '704'], true)                     => 'ewallet',
            in_array($code, ['706', '707'], true)                                                       => 'retail',
            in_array($code, ['709', '807', '820'], true)                                                => 'paylater',
            default                                                                                     => 'other',
        };
    }

    /**
     * Metode yang bisa dipilih pembeli: terdaftar di merchant, dibatasi pilihan admin kalau ada.
     * Kosong kalau daftar tidak bisa diambil dan admin tidak memilih — checkout kembali ke Xpress.
     *
     * @return list<array{code: string, label: string, group: string}>
     */
    public function checkoutChannels(): array
    {
        $registered = $this->registeredChannels();
        $enabled    = $this->enabledChannels();

        if ($registered === null) {
            $channels = array_intersect_key(self::CHANNELS, array_flip($enabled));
        } else {
            $channels = $enabled ? array_intersect_key($registered, array_flip($enabled)) : $registered;
        }

        $list = [];
        foreach ($channels as $code => $label) {
            $list[] = ['code' => (string) $code, 'label' => $label, 'group' => self::channelGroup((string) $code)];
        }
        return $list;
    }

    public function isAvailableChannel(?string $code): bool
    {
        return $code !== null && in_array($code, array_column($this->checkoutChannels(), 'code'), true);
    }

    /**
     * Detail bayar untuk ditampilkan di halaman pesanan, bentuknya sama dengan detail Core API Midtrans
     * supaya tampilannya bisa dipakai bersama. Null untuk channel yang dibayar di halaman Faspay.
     */
    public static function paymentDetails(Order $order): ?array
    {
        $code = $order->faspay_channel;
        if (! $code || ! $order->faspay_trx_id || ! in_array(self::channelGroup($code), self::IN_PAGE_GROUPS, true)) {
            return null;
        }

        $label = self::CHANNELS[$code] ?? $code;
        return self::channelGroup($code) === 'va'
            ? ['type' => 'bank_transfer', 'bank' => trim(str_replace('Virtual Account', '', $label)), 'va_number' => $order->faspay_trx_id]
            : ['type' => 'cstore', 'store' => $label, 'payment_code' => $order->faspay_trx_id];
    }

    /** Satu setting payment_gateway, jadi Midtrans dan Faspay tidak mungkin aktif bersamaan. */
    public function isEnabled(): bool
    {
        return StoreSetting::get('payment_gateway', 'midtrans') === 'faspay';
    }

    /**
     * Kosong = payment_channel tidak dikirim, Faspay menampilkan channel yang terdaftar di merchant.
     * Mengirim channel yang belum terdaftar membuat Faspay menolak transaksi ("702 not registered to merchant").
     */
    public function enabledChannels(): array
    {
        $saved = json_decode(StoreSetting::get('faspay_enabled_channels', '[]') ?: '[]', true);
        // Key numerik di CHANNELS jadi integer di PHP; Faspay & validasi butuh string.
        return is_array($saved) ? array_map('strval', array_values($saved)) : [];
    }

    /**
     * Channel yang terdaftar di merchant (Payment Channel Inquiry), [kode => nama].
     * Null kalau belum dikonfigurasi atau Faspay tidak bisa dihubungi; null tidak di-cache.
     */
    public function registeredChannels(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $key = 'faspay_channels:' . md5($this->debitUrl() . $this->merchantId() . $this->userId() . $this->password());

        return \Illuminate\Support\Facades\Cache::remember($key, now()->addMinutes(10), function () {
            $data = $this->postDebit('/cvr/100001/10', [
                'request'     => 'Request List of Payment Gateway',
                'merchant_id' => $this->merchantId(),
                'merchant'    => $this->merchantName(),
                'signature'   => sha1(md5($this->userId() . $this->password())),
            ]);
            if (($data['response_code'] ?? null) !== '00' || ! is_array($data['payment_channel'] ?? null)) {
                return null;
            }

            $channels = [];
            foreach ($data['payment_channel'] as $pg) {
                $code = (string) ($pg['pg_code'] ?? '');
                if ($code !== '') {
                    $channels[$code] = self::CHANNELS[$code] ?? ($pg['pg_name'] ?? $code);
                }
            }
            return $channels;
        });
    }

    public function merchantId(): string
    {
        return (string) (StoreSetting::get('faspay_merchant_id') ?: env('FASPAY_MERCHANT_ID', ''));
    }

    public function merchantName(): string
    {
        return (string) (StoreSetting::get('faspay_merchant_name') ?: env('FASPAY_MERCHANT_NAME', ''));
    }

    private function userId(): string
    {
        return (string) (StoreSetting::get('faspay_user_id') ?: env('FASPAY_USER_ID', ''));
    }

    private function password(): string
    {
        return (string) (StoreSetting::get('faspay_password') ?: env('FASPAY_PASSWORD', ''));
    }

    private function xpressUrl(): string
    {
        return rtrim(StoreSetting::get('faspay_xpress_url') ?: self::SANDBOX_XPRESS_URL, '/');
    }

    private function debitUrl(): string
    {
        return rtrim(StoreSetting::get('faspay_debit_url') ?: self::SANDBOX_DEBIT_URL, '/');
    }

    public function isConfigured(): bool
    {
        return $this->merchantId() !== '' && $this->userId() !== '' && $this->password() !== '';
    }

    /** sha1(md5(user_id + password + ...parts)) — dipakai semua endpoint Faspay dengan bagian berbeda. */
    public function signature(string ...$parts): string
    {
        return sha1(md5($this->userId() . $this->password() . implode('', $parts)));
    }

    /**
     * Buat transaksi. $billNo harus unik per transaksi; untuk memperbarui transaksi
     * yang kedaluwarsa pakai order_number-<timestamp> (maks. 32 karakter).
     *
     * Tanpa $channel: Xpress, pembeli memilih metode di halaman Faspay.
     * Dengan $channel: Debit Post Data Transaction untuk satu metode; trx_id = nomor VA / kode bayar
     * (lihat paymentDetails()), metode lain tetap memakai redirect_url.
     *
     * @return array{success: bool, redirect_url?: string, trx_id?: string|null, message?: string}
     */
    public function createTransaction(Order $order, string $billNo, ?string $channel = null): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Faspay belum dikonfigurasi.'];
        }

        $order->loadMissing('items', 'user');
        $total   = (int) round($order->grand_total);
        $billed  = now('Asia/Jakarta');
        $expired = $order->created_at->copy()->addHours(24)->timezone('Asia/Jakarta');
        if ($expired->lte($billed)) {
            $expired = $billed->copy()->addHours(24);
        }

        $payload = [
            'merchant_id'      => $this->merchantId(),
            'bill_no'          => $billNo,
            'bill_date'        => $billed->format('Y-m-d H:i:s'),
            'bill_expired'     => $expired->format('Y-m-d H:i:s'),
            'bill_desc'        => self::text("Pembayaran pesanan {$order->order_number}", 128),
            'bill_gross'       => (string) $total,
            'bill_miscfee'     => '0',
            'bill_total'       => (string) $total,
            'cust_no'          => mb_substr((string) ($order->user_id ?? 'guest'), 0, 32),
            'cust_name'        => self::text($order->receiver_name ?? $order->user?->name ?? 'Customer', 32),
            'return_url'       => route('faspay.return'),
            'msisdn'           => $this->normalizePhone($order->receiver_phone),
            'email'            => $order->user?->email ?? $order->guest_email ?? '',
            'receiver_name_for_shipping' => self::text($order->receiver_name, 100),
            'shipping_address' => self::text($order->shipping_address, 200),
            'item'             => $this->items($order),
            'merchant_logo'    => $this->logoUrl(),
            'signature'        => $this->signature($billNo, (string) $total),
        ];
        if ($channel) {
            unset($payload['return_url'], $payload['merchant_logo']);
            $payload = [
                'request'         => 'Post Data Transaction',
                'merchant'        => self::text($this->merchantName(), 32),
                'bill_currency'   => 'IDR',
                'payment_channel' => $channel,
                'pay_type'        => '1',
                'terminal'        => '10',
                'item'            => array_map(fn ($i) => $i + ['payment_plan' => '1', 'tenor' => '00', 'merchant_id' => $this->merchantId()], $payload['item']),
                'signature'       => $this->signature($billNo),
            ] + $payload;
            $url = $this->debitUrl() . '/cvr/300011/10';
        } else {
            if ($channels = $this->enabledChannels()) {
                $payload['payment_channel'] = $channels;
            }
            $url = $this->xpressUrl();
        }

        try {
            $response = Http::timeout(30)->acceptJson()->post($url, $payload);
            $data     = $response->json() ?? [];
            $data     = $data['response_error'] ?? $data;

            if (($data['response_code'] ?? null) === '00' && (! empty($data['redirect_url']) || ! empty($data['trx_id']))) {
                parse_str((string) parse_url($data['redirect_url'] ?? '', PHP_URL_QUERY), $query);
                return [
                    'success'      => true,
                    'redirect_url' => $data['redirect_url'] ?? null,
                    'trx_id'       => $data['trx_id'] ?? $query['trx_id'] ?? null,
                    'expired_at'   => $expired,
                ];
            }

            Log::warning('Faspay createTransaction failed', ['bill_no' => $billNo, 'channel' => $channel, 'status' => $response->status(), 'body' => $response->body()]);
            return ['success' => false, 'message' => $data['response_desc'] ?? 'Gagal membuat transaksi Faspay.'];
        } catch (\Exception $e) {
            Log::error('Faspay createTransaction exception', ['bill_no' => $billNo, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Gagal terhubung ke Faspay.'];
        }
    }

    /**
     * Inquiry Payment Status untuk transaksi aktif order. Null kalau order belum punya transaksi
     * atau Faspay tidak bisa dihubungi.
     */
    public function inquiry(Order $order): ?array
    {
        if (! $order->faspay_trx_id || ! $order->faspay_bill_no) {
            return null;
        }

        return $this->postDebit('/cvr/100004/10', [
            'request'     => 'Inquiry Payment Status',
            'trx_id'      => $order->faspay_trx_id,
            'merchant_id' => $this->merchantId(),
            'bill_no'     => $order->faspay_bill_no,
            'signature'   => $this->signature($order->faspay_bill_no),
        ]);
    }

    /** Batalkan transaksi Faspay yang belum dibayar. */
    public function cancel(Order $order, string $reason): bool
    {
        if (! $order->faspay_trx_id || ! $order->faspay_bill_no) {
            return false;
        }

        $data = $this->postDebit('/cvr/100005/10', [
            'request'        => 'Canceling Payment',
            'trx_id'         => $order->faspay_trx_id,
            'merchant_id'    => $this->merchantId(),
            'merchant'       => $this->merchantName(),
            'bill_no'        => $order->faspay_bill_no,
            'payment_cancel' => mb_substr($reason, 0, 50),
            'signature'      => $this->signature($order->faspay_bill_no),
        ]);

        return ($data['response_code'] ?? null) === '00';
    }

    public function verifyNotification(array $payload): bool
    {
        $expected = $this->signature((string) ($payload['bill_no'] ?? ''), (string) ($payload['payment_status_code'] ?? ''));
        return hash_equals($expected, (string) ($payload['signature'] ?? ''));
    }

    /** payment_status_code Faspay → status order. Null = tidak mengubah status. */
    public static function resolveLocalStatus(string|int|null $code): ?string
    {
        return match ((string) $code) {
            '2'      => 'paid',
            '7', '8' => 'cancelled',
            default  => null, // 0/1 belum/sedang diproses, 3 gagal (pembeli boleh coba lagi), 4 reversal, 5/9
        };
    }

    /**
     * Terapkan status pembayaran Faspay ke order (dari webhook, return URL, atau Cek Pembayaran).
     * Hanya transaksi aktif ($billNo = faspay_bill_no order) yang boleh mengubah status, supaya
     * transaksi lama yang sudah diganti tidak membatalkan atau melunasi order secara keliru.
     *
     * @return string|null status order yang baru, atau null kalau tidak berubah
     */
    public function applyPaymentStatus(Order $order, string $billNo, string|int|null $statusCode, ?string $channel = null, ?string $trxId = null): ?string
    {
        if ($order->faspay_bill_no !== $billNo) {
            Log::info('Faspay: abaikan status transaksi yang bukan transaksi aktif', ['bill_no' => $billNo, 'active' => $order->faspay_bill_no]);
            return null;
        }

        $order->update(array_filter([
            'faspay_trx_id'          => $trxId ?: null,
            'faspay_payment_channel' => $channel ?: null,
        ]));

        $target = self::resolveLocalStatus($statusCode);
        if (! $target) {
            return null;
        }

        $orders  = app(OrderService::class);
        $changed = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $target, $channel, $orders) {
            $locked = Order::lockForUpdate()->find($order->id);
            if (! $locked || ! in_array($locked->status, ['pending', 'reviewing'])) {
                return null;
            }
            if ($target === 'paid') {
                $locked->update(['payment_method' => self::paymentLabel($channel ?: $locked->faspay_payment_channel)]);
                $orders->updateStatus($locked, 'paid', 'Pembayaran dikonfirmasi otomatis via Faspay.');
            } else {
                $orders->updateStatus($locked, 'cancelled', 'Pembayaran dibatalkan/kedaluwarsa via Faspay.');
            }
            return $target;
        });

        if ($changed === 'paid') {
            $order->refresh();
            $email = $order->user?->email ?? $order->guest_email;
            if ($email) {
                \Illuminate\Support\Facades\Mail::to($email)->queue(new \App\Mail\PaymentConfirmedMail($order));
            }
        }

        return $changed;
    }

    public static function isFaspayOrder(Order $order): bool
    {
        return str_starts_with(strtolower($order->payment_method ?? ''), 'faspay');
    }

    public static function paymentLabel(?string $channel): string
    {
        return $channel ? "Faspay - {$channel}" : 'Faspay';
    }

    /**
     * Cek kredensial lewat Inquiry dengan transaksi fiktif: 55 = user/password salah,
     * 03 = merchant tidak dikenal, 56 = IP server belum di-whitelist Faspay.
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Merchant ID, User ID, dan Password Faspay wajib diisi.'];
        }

        $billNo = 'PING' . time();
        $data   = $this->postDebit('/cvr/100004/10', [
            'request'     => 'Inquiry Payment Status',
            'trx_id'      => '0000000000000000',
            'merchant_id' => $this->merchantId(),
            'bill_no'     => $billNo,
            'signature'   => $this->signature($billNo),
        ]);

        if ($data === null) {
            return ['success' => false, 'message' => 'Tidak bisa terhubung ke Faspay.'];
        }

        $code = (string) ($data['response_code'] ?? '');
        $desc = $data['response_desc'] ?? '-';

        return match ($code) {
            '55'    => ['success' => false, 'message' => "User ID atau Password Faspay salah ({$desc})."],
            '03'    => ['success' => false, 'message' => "Merchant ID tidak dikenali Faspay ({$desc})."],
            '56'    => ['success' => false, 'message' => "IP server belum di-whitelist Faspay ({$desc})."],
            ''      => ['success' => false, 'message' => 'Respons Faspay tidak dikenali.'],
            default => ['success' => true, 'message' => "Terhubung ke Faspay. Respons: {$code} {$desc}."],
        };
    }

    private function postDebit(string $path, array $payload): ?array
    {
        try {
            $response = Http::timeout(30)->acceptJson()->post($this->debitUrl() . $path, $payload);
            $data     = $response->json();
            if (! is_array($data)) {
                Log::warning('Faspay response bukan JSON', ['path' => $path, 'status' => $response->status(), 'body' => $response->body()]);
                return null;
            }
            // Error dibungkus: {"response_error":{"response_code":"55",...}}
            return $data['response_error'] ?? $data;
        } catch (\Exception $e) {
            Log::error('Faspay request exception', ['path' => $path, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Rincian item untuk halaman Xpress. Jumlahnya dibuat sama dengan bill_total: diskon voucher
     * dikurangkan dari baris ongkir/produk karena dokumentasi tidak menyebut item bernilai negatif.
     */
    private function items(Order $order): array
    {
        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'product' => self::text($item->product_name, 50),
                'qty'     => (string) $item->quantity,
                'amount'  => (string) (int) round($item->price_at_purchase),
            ];
        }
        foreach (['Ongkos Kirim' => $order->shipping_cost, 'Biaya Layanan' => $order->service_fee] as $name => $amount) {
            if ((float) $amount > 0) {
                $items[] = ['product' => $name, 'qty' => '1', 'amount' => (string) (int) round($amount)];
            }
        }

        $listed = array_sum(array_map(fn ($i) => (int) $i['amount'] * (int) $i['qty'], $items));
        $total  = (int) round($order->grand_total);

        // ponytail: kalau ada diskon, ringkas jadi satu baris agar jumlah item = bill_total.
        // Ganti ke baris diskon terpisah kalau Faspay mengonfirmasi item bernilai negatif didukung.
        if ($listed !== $total) {
            return [['product' => self::text("Pesanan {$order->order_number}", 50), 'qty' => '1', 'amount' => (string) $total]];
        }

        return $items;
    }

    /**
     * Field teks Xpress hanya menerima huruf, angka, spasi, dan . - / & # : + _ @ (dicek ke sandbox);
     * koma, kutip, kurung, dll. ditolak "<field> must be alphanumeric". Aksen diubah ke ASCII.
     */
    public static function text(?string $value, int $max): string
    {
        $clean = preg_replace('/[^A-Za-z0-9 .\/&#:+_@-]+/', ' ', \Illuminate\Support\Str::ascii($value ?? ''));
        return mb_substr(trim(preg_replace('/\s+/', ' ', $clean)), 0, $max);
    }

    private function logoUrl(): string
    {
        $icon = \App\Models\Appearance::latest()->value('icon_app');
        return $icon ? url(Storage::url($icon)) : url('/favicon.ico');
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone ?? '');
        return str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;
    }
}
