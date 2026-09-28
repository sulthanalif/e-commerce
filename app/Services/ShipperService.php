<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShipperService
{
    private function baseUrl(): string
    {
        $url = rtrim(StoreSetting::get('shipper_base_url', '') ?: config('services.shipper.base_url', 'https://merchant-api.shipper.id/v3'), '/');

        // Tanpa /v3 Shipper menjawab 403 "Unauthorized Access", seolah API key salah.
        return str_ends_with($url, '/v3') ? $url : $url . '/v3';
    }

    private function apiKey(): string
    {
        $fromDb = StoreSetting::get('shipper_api_key', '');
        if ($fromDb) return $fromDb;

        return config('services.shipper.api_key', '');
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone ?? '');

        // Shipper API v3 biasanya mengharapkan format internasional tanpa tanda + (628...)
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        // Jika tidak diawali 62, tambahkan (asumsi nomor Indonesia)
        if (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        // Shipper butuh min 10 digit (62 + 8 + 7 digit nomor), max 15
        if (strlen($digits) < 10) {
            return '';
        }

        return $digits;
    }

    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        $request = Http::withHeaders([
            'X-API-Key'    => $this->apiKey(),
            'Content-Type' => 'application/json',
        ]);

        if (! config('services.shipper.verify_ssl', true)) {
            $request = $request->withoutVerifying();
        }

        return $request;
    }

    public function getRates(array $params): array
    {
        // $params: origin_area_id, destination_area_id, weight, height, length, width, item_value
        try {
            $insuranceEnabled = filter_var(StoreSetting::get('shipping_insurance', false), FILTER_VALIDATE_BOOLEAN);
            $handlingFee      = (float) StoreSetting::get('handling_fee', 0);
            $activeCouriers   = json_decode(StoreSetting::get('active_couriers', '[]'), true) ?? [];

            // ponytail: use_insurance tidak dikirim ke endpoint pricing — sudah diuji di sandbox,
            // hasilnya identik dengan/tanpa param ini. Asuransi baru berpengaruh saat create order.
            $basePayload = [
                'origin'      => ['area_id' => (int) $params['origin_area_id']],
                'destination' => ['area_id' => (int) $params['destination_area_id']],
                'weight'      => (float) ($params['weight'] ?? 1),
                'height'      => (float) ($params['height'] ?? 10),
                'length'      => (float) ($params['length'] ?? 10),
                'width'       => (float) ($params['width'] ?? 10),
                'item_value'  => (int) ($params['item_value'] ?? 0),
                'cod'         => false,
                'for_order'   => true,
                'sort_by'     => ['final_price'],
            ];

            $allRates = [];
            foreach (['regular', 'express', 'same-day', 'trucking'] as $rateType) {
                try {
                    $response = $this->http()->post("{$this->baseUrl()}/pricing/domestic/{$rateType}", $basePayload);
                    if ($response->successful()) {
                        $allRates = array_merge($allRates, $this->formatRates($response->json(), $activeCouriers, $handlingFee, $insuranceEnabled));
                    }
                } catch (\Exception $e) {
                    Log::warning("Shipper getRates failed for {$rateType}", ['error' => $e->getMessage()]);
                }
            }

            if (! empty($allRates)) {
                usort($allRates, fn ($a, $b) => $a['price'] <=> $b['price']);
                return $allRates;
            }

            // Jika kurir aktif sudah dikonfigurasi tapi tidak ada yang tersedia untuk rute ini,
            // kembalikan array kosong agar user tahu tidak ada kurir yang bisa dipilih.
            // Fallback hanya dipakai jika admin belum konfigurasi Shipper sama sekali.
            if (! empty($activeCouriers)) {
                return [];
            }

            return $this->fallbackRates();
        } catch (\Exception $e) {
            // Jangan tampilkan tarif cadangan saat Shipper error: harganya karangan dan
            // order Shipper-nya tidak punya rate_id yang valid.
            Log::error('Shipper getRates exception', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Fetch all available rate services grouped for the settings catalog.
     * Uses origin=destination (self-route) with dummy dimensions to discover services.
     */
    public function getServiceCatalog(): array
    {
        $originAreaId = $this->getOriginAreaId();
        if (! $originAreaId) return [];

        // Each rate type may need different dummy dimensions to trigger a valid response.
        // trucking requires heavier weight; same-day/instant require same-city route (origin=dest covers this).
        $payloadByType = [
            'regular'  => ['weight' => 1,  'height' => 10,  'length' => 10,  'width' => 10,  'item_value' => 10000],
            'express'  => ['weight' => 1,  'height' => 10,  'length' => 10,  'width' => 10,  'item_value' => 10000],
            'same-day' => ['weight' => 1,  'height' => 10,  'length' => 10,  'width' => 10,  'item_value' => 10000],
            'trucking' => ['weight' => 10, 'height' => 30,  'length' => 40,  'width' => 30,  'item_value' => 100000],
            'instant'  => ['weight' => 1,  'height' => 10,  'length' => 10,  'width' => 10,  'item_value' => 10000],
        ];

        $catalog = [];
        foreach ($payloadByType as $rateType => $dims) {
            $payload = array_merge([
                'origin'        => ['area_id' => (int) $originAreaId],
                'destination'   => ['area_id' => (int) $originAreaId],
                'cod'           => false,
                'for_order'     => false,
                'use_insurance' => false,
            ], $dims);

            try {
                $response = $this->http()->post("{$this->baseUrl()}/pricing/domestic/{$rateType}", $payload);
                if (! $response->successful()) continue;

                foreach ($response->json('data.pricings', []) as $pricing) {
                    $rateId = (string) ($pricing['rate']['id'] ?? '');
                    if (! $rateId || isset($catalog[$rateId])) continue;

                    $catalog[$rateId] = [
                        'logistic_id'   => (string) ($pricing['logistic']['id'] ?? ''),
                        'logistic_name' => $pricing['logistic']['name'] ?? '',
                        'logistic_code' => strtolower($pricing['logistic']['code'] ?? ''),
                        'logo_url'      => $pricing['logistic']['logo_url'] ?? null,
                        'rate_id'       => $rateId,
                        'rate_name'     => $pricing['rate']['name'] ?? '',
                        'rate_type'     => $pricing['rate']['type'] ?? ucfirst($rateType),
                    ];
                }
            } catch (\Exception $e) {
                Log::warning("Shipper getServiceCatalog failed for {$rateType}", ['error' => $e->getMessage()]);
            }
        }

        return array_values($catalog);
    }

    public function searchArea(string $query): array
    {
        try {
            $response = $this->http()->get("{$this->baseUrl()}/location", ['keyword' => $query]);

            if ($response->successful()) {
                return $response->json('data', []);
            }

            Log::warning('Shipper searchArea failed', ['status' => $response->status(), 'body' => $response->body()]);
            return [];
        } catch (\Exception $e) {
            Log::error('Shipper searchArea exception', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Area ID Shipper (level kelurahan) untuk alamat dari WilayahSelector, atau null kalau tidak ada yang cocok.
     *
     * Jangan pakai hasil pertama pencarian: kata kunci kecamatan saja bisa jatuh ke kota lain
     * ("Gambir" → Tebing Tinggi, Sumut), dan ID kecamatan yang dikirim sebagai area_id diterima
     * Shipper sebagai kelurahan lain. Nama kota dari API wilayah ("Kota Administrasi Jakarta
     * Selatan") dan Shipper ("Bogor, Kab.") berbeda format, spasinya pun bisa beda
     * ("Gegerkalong" vs "Geger Kalong"), jadi dibandingkan tanpa kata administratif dan tanpa spasi.
     */
    public function resolveAreaId(string $village, string $district, string $city = ''): ?string
    {
        $words = fn (?string $s) => trim(preg_replace(
            ['/\b(kota|kabupaten|kab|administrasi|adm)\b/u', '/[^a-z0-9]+/u'],
            ['', ' '],
            mb_strtolower($s ?? ''),
        ));
        $key = fn (?string $s) => str_replace(' ', '', $words($s));
        [$v, $d, $c] = [$key($village), $key($district), $key($city)];
        if ($v === '' || $d === '') return null;

        foreach (array_unique(array_filter([trim("$village $district {$words($city)}"), "$village $district"])) as $keyword) {
            foreach ($this->searchArea($keyword) as $a) {
                if ($key($a['adm_level_5']['name'] ?? '') === $v
                    && $key($a['adm_level_4']['name'] ?? '') === $d
                    && ($c === '' || $key($a['adm_level_3']['name'] ?? '') === $c)) {
                    return (string) $a['adm_level_5']['id'];
                }
            }
        }

        return null;
    }

    public function getLogistics(): array
    {
        try {
            $response = $this->http()->get("{$this->baseUrl()}/logistic");

            if ($response->successful()) {
                return $response->json('data', []);
            }

            Log::warning('Shipper getLogistics failed', ['status' => $response->status(), 'body' => $response->body()]);
            return [];
        } catch (\Exception $e) {
            Log::error('Shipper getLogistics exception', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function testConnection(?string $apiKey = null): array
    {
        try {
            $http = $apiKey
                ? Http::withHeaders(['X-API-Key' => $apiKey, 'Content-Type' => 'application/json'])
                : $this->http();
            $response = $http->get("{$this->baseUrl()}/logistic", ['limit' => 1]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Koneksi ke Shipper berhasil. API Key valid.',
                ];
            }

            return [
                'success' => false,
                'message' => 'Gagal terhubung ke Shipper. Status: ' . $response->status(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Kesalahan sistem saat mencoba koneksi: ' . $e->getMessage(),
            ];
        }
    }

    public function createOrder(array $data): array
    {
        try {
            $response = $this->http()->post("{$this->baseUrl()}/order", $data);

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            Log::warning('Shipper createOrder failed', ['status' => $response->status(), 'body' => $response->body()]);
            return ['success' => false, 'message' => $response->json('metadata.errors.0.message', 'Gagal membuat order Shipper.')];
        } catch (\Exception $e) {
            Log::error('Shipper createOrder exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function createOrderForOrder(Order $order): array
    {
        $originAreaId = $this->getOriginAreaId();
        $destAreaId   = $order->shipper_destination_area_id;

        if (! $originAreaId) {
            return ['success' => false, 'message' => 'Origin area ID belum dikonfigurasi di pengaturan toko.'];
        }

        if (! $destAreaId) {
            // Attempt fallback: search Shipper area by district name from saved address
            $district = $order->address?->district ?? '';
            if ($district) {
                $results = $this->searchArea($district);
                $destAreaId = ! empty($results) ? (string) ($results[0]['id'] ?? '') : '';
            }
        }

        if (! $destAreaId) {
            return ['success' => false, 'message' => 'Destination area ID tidak ditemukan. Isi shipper_destination_area_id pada order atau pastikan alamat memiliki kecamatan yang valid.'];
        }

        $storeName        = StoreSetting::get('store_name', 'Toko');
        $storePhone       = StoreSetting::get('store_phone', '');
        $storeAddress     = StoreSetting::get('store_address', '-');
        // Selalu true: kalau item_value melewati threshold Shipper, use_insurance=false ditolak
        // dengan error 21018 "This order must use insurance.". Siapa yang menanggung biayanya
        // diatur di harga yang ditampilkan ke pembeli — lihat self::buyerPrice().
        $insuranceEnabled = true;

        $consigneePhone = $this->normalizePhone($order->receiver_phone);
        if (! $consigneePhone) {
            return ['success' => false, 'message' => 'Nomor telepon penerima (consignee) tidak valid atau kosong. Pastikan nomor diawali 08 dan minimal 8 digit.'];
        }

        $consignerPhone = $this->normalizePhone($storePhone);
        if (! $consignerPhone) {
            return ['success' => false, 'message' => 'Nomor telepon toko (consigner) tidak valid. Periksa pengaturan Nomor Telepon Toko di Store Settings.'];
        }

        $totalWeight = $order->items->sum(fn ($i) => $i->quantity * 500); // 500g per item default
        $totalWeight = max(1, $totalWeight);

        $payload = [
            'coverage'     => 'domestic',
            'payment_type' => 'postpay',
            'external_id'  => $order->order_number,
            'consigner'    => [
                'name'         => $storeName,
                'phone_number' => $consignerPhone,
            ],
            'consignee'    => [
                'name'         => $order->receiver_name ?? 'Penerima',
                'phone_number' => $consigneePhone,
            ],
            'origin'       => [
                'address' => $storeAddress,
                'area_id' => (int) $originAreaId,
            ],
            'destination'  => [
                'address' => $order->shipping_address ?? $order->address?->full_address ?? '-',
                'area_id' => (int) $destAreaId,
            ],
            'package'      => [
                'weight'       => (float) ($totalWeight / 1000), // convert gram to kg
                'height'       => 10,
                'length'       => 10,
                'width'        => 10,
                'package_type' => 2,
                'price'        => (int) $order->total_product_price,
                'items'        => $order->items->map(fn ($i) => [
                    'name'  => $i->product_name,
                    'price' => (int) $i->price_at_purchase,
                    'qty'   => $i->quantity,
                ])->toArray(),
            ],
            'courier' => ['cod' => false, 'use_insurance' => $insuranceEnabled],
        ];

        if ($order->shipper_rate_id && is_numeric($order->shipper_rate_id)) {
            $payload['courier']['rate_id'] = (int) $order->shipper_rate_id;
        }

        $result = $this->createOrder($payload);

        // Self-healing: On ANY failure, check if the order actually exists on Shipper.
        // This handles "ExternalID has existed" (409) AND "Internal Server Error" (500) 
        // if the 500 happened AFTER Shipper successfully saved the order.
        if (! $result['success']) {
            $errorMessage = (string) ($result['message'] ?? '');
            Log::info('Shipper creation failed, attempting self-healing search', [
                'order_number' => $order->order_number,
                'error'        => $errorMessage
            ]);

            $existing = $this->findByExternalId($order->order_number);
            
            if ($existing) {
                Log::info('Shipper self-healing success: Existing order found', ['shipper_order_id' => $existing['order_id']]);
                return [
                    'success'  => true,
                    'order_id' => $existing['order_id'],
                    'awb'      => $existing['awb_number'] ?? null,
                    'is_retry' => true
                ];
            }
        }

        if ($result['success']) {
            $orderId = $result['data']['data']['order_id'] ?? null;
            if ($orderId) {
                // Fetch AWB from Get Order
                $detail = $this->getOrderDetail($orderId);
                $awb    = $detail['awb_number'] ?? null;
                return ['success' => true, 'order_id' => $orderId, 'awb' => $awb];
            }
        }

        return $result;
    }

    public function findByExternalId(string $externalId): ?array
    {
        try {
            Log::info('Searching Shipper order by external_id via dedicated endpoint', ['external_id' => $externalId]);
            
            // Per Shipper documentation, the correct endpoint is /v3/order/external-id/{external_id}
            $response = $this->http()->get("{$this->baseUrl()}/order/external-id/{$externalId}");

            if ($response->successful()) {
                $order = $response->json('data');
                if ($order && ($order['external_id'] ?? '') === $externalId) {
                    Log::info('Shipper order found via external-id endpoint', ['shipper_order_id' => $order['order_id']]);
                    return $order;
                }
            }

            Log::warning('Shipper search by external-id endpoint failed or not found', [
                'status' => $response->status(),
                'body'   => $response->body()
            ]);

            // Fallback: search last 50 orders and manually filter
            Log::info('Falling back to manual search in latest 50 orders');
            $response = $this->http()->get("{$this->baseUrl()}/order", [
                'limit' => 50,
            ]);

            if ($response->successful()) {
                $orders = $response->json('data.orders', []);
                foreach ($orders as $order) {
                    if (($order['external_id'] ?? '') === $externalId) {
                        Log::info('Order found in manual search fallback', ['shipper_order_id' => $order['order_id']]);
                        return $order;
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Shipper findByExternalId exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getOrderDetail(string $shipperOrderId): array
    {
        try {
            $response = $this->http()->get("{$this->baseUrl()}/order/{$shipperOrderId}");

            if ($response->successful()) {
                return $response->json('data', []);
            }

            Log::warning('Shipper getOrderDetail failed', ['id' => $shipperOrderId, 'status' => $response->status()]);
            return [];
        } catch (\Exception $e) {
            Log::error('Shipper getOrderDetail exception', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get document URL from Shipper (Label or Receipt).
     * @param string $shipperOrderId
     * @param string $type 'LBL' for Label, 'RCP' for Receipt
     * @return string|null
     */
    public function getDocument(string $shipperOrderId, string $type = 'LBL'): ?string
    {
        try {
            $response = $this->http()->post("{$this->baseUrl()}/order/label", [
                'id'   => [$shipperOrderId],
                'type' => $type,
            ]);

            if ($response->successful()) {
                return $response->json('data.url');
            }

            Log::warning('Shipper getDocument failed', [
                'id'     => $shipperOrderId,
                'type'   => $type,
                'status' => $response->status(),
                'body'   => $response->body()
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('Shipper getDocument exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get shipping label URL from Shipper.
     * Deprecated: use getDocument($id, 'LBL') instead.
     */
    public function getShippingLabel(string $shipperOrderId, string $type = 'thermal'): ?string
    {
        return $this->getDocument($shipperOrderId, 'LBL');
    }

    /**
     * Parse raw Shipper trackings into a simple array for display.
     * Each entry: [timestamp, status_name, logistic_status, location, remark]
     */
    public function parseTrackingEvents(array $orderDetail): array
    {
        $trackings = $orderDetail['trackings'] ?? [];
        $events    = [];

        foreach ($trackings as $t) {
            $events[] = [
                'timestamp'      => $t['created_date'] ?? $t['updated_date'] ?? null,
                'status_code'    => $t['shipper_status']['code'] ?? 0,
                'status_name'    => $t['shipper_status']['name'] ?? '',
                'logistic_status'=> $t['logistic_status']['name'] ?? '',
                'location'       => $t['location'] ?? '',
                'remark'         => $t['remark'] ?? '',
            ];
        }

        // Newest first
        return array_reverse($events);
    }

    /**
     * Status order kita berdasarkan tracking Shipper terakhir, atau null kalau belum berubah.
     *
     * Kode diambil dari daftar resmi Shipper Status (= external_status pada webhook):
     * https://logistics-docs.shipper.id/docs/shipper-external-status
     *   999                  = dibatalkan (FINAL)
     *   1000, 1001           = masih persiapan
     *   1010-1420            = sudah dijemput / dalam perjalanan / retur
     *   1370, 1380           = gagal kirim & paket hilang (FINAL) — butuh tindakan admin
     *   2000, 2010, 3000     = terkirim (FINAL)
     */
    public function resolveStatusFromTracking(array $orderDetail): ?string
    {
        $trackings = $orderDetail['trackings'] ?? [];
        if (empty($trackings)) return null;

        $latest = end($trackings);
        $code   = (int) ($latest['shipper_status']['code'] ?? 0);

        if (in_array($code, [1370, 1380], true)) {
            Log::warning('Shipper: order butuh tindakan manual', [
                'order_id' => $orderDetail['order_id'] ?? null,
                'code'     => $code,
                'status'   => $latest['shipper_status']['name'] ?? '',
            ]);
        }

        return self::mapShipperStatusCode($code);
    }

    public static function mapShipperStatusCode(int $code): ?string
    {
        if (in_array($code, [2000, 2010, 3000], true)) return 'completed';
        if ($code === 999) return 'cancelled';

        // ponytail: gagal kirim (1370) & paket hilang (1380) sengaja TIDAK ditutup otomatis —
        // order tetap berstatus shipping supaya admin menanganinya (klaim/retur/refund).
        // Ubah ke 'cancelled' kalau nanti mau otomatis.
        if ($code >= 1010 && $code <= 1420) return 'shipping';

        return null;
    }

    /**
     * Batalkan order di Shipper. Order yang sudah berstatus batal di Shipper (999) dianggap sukses,
     * karena Shipper menolak cancel ulang dengan 25002 "Order Cannot Be Canceled".
     */
    public function cancelOrder(string $shipperOrderId, string $reason): array
    {
        try {
            $response = $this->http()->delete("{$this->baseUrl()}/order/{$shipperOrderId}", ['reason' => $reason]);

            // Dokumentasi Shipper: sukses hanya kalau data.cancel_order.cancel = true.
            if ($response->successful() && $response->json('data.cancel_order.cancel') === true) {
                Log::info('Shipper cancelOrder success', ['order_id' => $shipperOrderId, 'body' => $response->json()]);
                return ['success' => true];
            }

            if ($this->resolveStatusFromTracking($this->getOrderDetail($shipperOrderId)) === 'cancelled') {
                return ['success' => true];
            }

            Log::warning('Shipper cancelOrder failed', ['order_id' => $shipperOrderId, 'status' => $response->status(), 'body' => $response->body()]);
            return ['success' => false, 'message' => $response->json('metadata.errors.0.message', 'Gagal membatalkan order di Shipper.')];
        } catch (\Exception $e) {
            Log::error('Shipper cancelOrder exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get available pickup timeslots from Shipper.
     * Returns array of { start_time, end_time } in Asia/Jakarta.
     */
    public function getPickupTimeslots(): array
    {
        try {
            $response = $this->http()->get("{$this->baseUrl()}/pickup/timeslot", [
                'time_zone' => 'Asia/Jakarta',
            ]);

            if ($response->successful()) {
                return $response->json('data.time_slots', []);
            }

            Log::warning('Shipper getPickupTimeslots failed', ['status' => $response->status()]);
            return [];
        } catch (\Exception $e) {
            Log::error('Shipper getPickupTimeslots exception', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Request pickup for a Shipper order.
     * If start_time + end_time given → POST /v3/pickup/timeslot (with timeslot).
     * Otherwise → POST /v3/pickup (without timeslot, pickup_time = now + 2h).
     */
    public function requestPickup(string $shipperOrderId, ?string $startTime = null, ?string $endTime = null): array
    {
        try {
            if ($startTime && $endTime) {
                // With timeslot
                $payload = [
                    'data' => [
                        'order_activation' => [
                            'order_id'   => [$shipperOrderId],
                            'timezone'   => 'Asia/Jakarta',
                            'start_time' => $startTime,
                            'end_time'   => $endTime,
                        ],
                    ],
                ];
                $url = "{$this->baseUrl()}/pickup/timeslot";
            } else {
                // Without timeslot — pickup 2 hours from now
                $payload = [
                    'data' => [
                        'order_activation' => [
                            'order_id'    => [$shipperOrderId],
                            'pickup_time' => now()->addHours(2)->toIso8601String(),
                        ],
                    ],
                ];
                $url = "{$this->baseUrl()}/pickup";
            }

            $response = $this->http()->post($url, $payload);

            if ($response->successful()) {
                $activations = $response->json('data.order_activations', []);
                $first       = $activations[0] ?? [];
                return [
                    'success'     => true,
                    'pickup_code' => $first['pickup_code'] ?? null,
                    'pickup_time' => $first['pickup_time'] ?? null,
                    'is_activate' => $first['is_activate'] ?? false,
                ];
            }

            $message = $response->json('metadata.errors.0.message', 'Gagal request penjemputan.');
            Log::warning('Shipper requestPickup failed', ['status' => $response->status(), 'body' => $response->body()]);
            return ['success' => false, 'message' => $message];
        } catch (\Exception $e) {
            Log::error('Shipper requestPickup exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Ongkir yang ditampilkan ke pembeli.
     *
     * Order SELALU dibuat dengan use_insurance=true (lihat createOrderForOrder), jadi biaya
     * asuransi selalu ada. Yang diatur setting `shipping_insurance` adalah siapa yang menanggung:
     * - true  → dibebankan ke pembeli. Di atas threshold Shipper sudah memasukkannya ke final_price
     *           (must_use_insurance=true), di bawah threshold harus ditambahkan sendiri.
     * - false → ditanggung toko, jadi komponen asuransi dikeluarkan dari harga yang ditampilkan.
     */
    public static function buyerPrice(float $finalPrice, float $insuranceFee, bool $mustUseInsurance, bool $chargeInsuranceToBuyer): float
    {
        if ($chargeInsuranceToBuyer) {
            return $finalPrice + ($mustUseInsurance ? 0 : $insuranceFee);
        }

        return $finalPrice - ($mustUseInsurance ? $insuranceFee : 0);
    }

    private function formatRates(array $response, array $activeCouriers = [], float $handlingFee = 0, bool $insuranceEnabled = true): array
    {
        // Jika admin belum pilih kurir sama sekali, kembalikan kosong
        // agar tidak ada kurir tidak terautentikasi yang muncul ke user.
        if (empty($activeCouriers)) {
            return [];
        }

        $rates    = [];
        $pricings = $response['data']['pricings'] ?? [];

        foreach ($pricings as $pricing) {
            $rateId = (string) ($pricing['rate']['id'] ?? '');

            // Strict: hanya tampilkan rate_id yang dipilih admin di pengaturan
            if (! in_array($rateId, $activeCouriers)) {
                continue;
            }

            // Lewati rate yang harganya 0 atau tidak tersedia ("Pricing is not available")
            $finalPrice = (float) ($pricing['final_price'] ?? 0);
            if ($finalPrice <= 0) {
                continue;
            }

            $rates[] = [
                'courier'      => $pricing['logistic']['name'] ?? '',
                'courier_code' => strtolower($pricing['logistic']['code'] ?? ''),
                'logo_url'     => $pricing['logistic']['logo_url'] ?? null,
                'service'      => $pricing['rate']['name'] ?? '',
                'service_code' => $rateId,
                'rate_type'    => $pricing['rate']['type'] ?? '',
                'price'        => self::buyerPrice(
                    $finalPrice,
                    (float) ($pricing['insurance_fee'] ?? 0),
                    (bool) ($pricing['must_use_insurance'] ?? false),
                    $insuranceEnabled,
                ) + $handlingFee,
                'etd'          => ($pricing['min_day'] ?? 0) . '-' . ($pricing['max_day'] ?? 0) . ' hari',
            ];
        }

        return $rates;
    }

    public function fallbackRates(): array
    {
        $handlingFee = (float) StoreSetting::get('handling_fee', 0);

        return [
            [
                'courier'      => 'JNE',
                'courier_code' => 'jne',
                'service'      => 'Reguler',
                'service_code' => 'jne_reg',
                'price'        => 25000 + $handlingFee,
                'etd'          => '2-3 hari',
            ],
            [
                'courier'      => 'JNE',
                'courier_code' => 'jne',
                'service'      => 'YES (Yakin Esok Sampai)',
                'service_code' => 'jne_yes',
                'price'        => 45000 + $handlingFee,
                'etd'          => '1 hari',
            ],
            [
                'courier'      => 'J&T Express',
                'courier_code' => 'jnt',
                'service'      => 'Reguler',
                'service_code' => 'jnt_reg',
                'price'        => 20000 + $handlingFee,
                'etd'          => '2-4 hari',
            ],
            [
                'courier'      => 'SiCepat',
                'courier_code' => 'sicepat',
                'service'      => 'BEST',
                'service_code' => 'sicepat_best',
                'price'        => 18000 + $handlingFee,
                'etd'          => '2-3 hari',
            ],
        ];
    }

    public function getOriginAreaId(): ?string
    {
        return StoreSetting::get('shipper_origin_area_id');
    }
}
