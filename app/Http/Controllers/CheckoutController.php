<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UploadPaymentProofRequest;
use App\Mail\OrderPlacedMail;
use App\Models\Affiliate;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ProductSku;
use App\Models\Voucher;
use App\Services\FaspayService;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\ShipperService;
use App\Services\VoucherService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(
        private OrderService    $orderService,
        private ShipperService  $shipperService,
        private VoucherService  $voucherService,
        private MidtransService $midtrans,
        private FaspayService   $faspay,
    ) {}

    public function index(): Response
    {
        $user      = auth()->user();
        $addresses = $user
            ? Address::where('user_id', $user->id)->orderByDesc('is_default')->get()
            : collect();

        return Inertia::render('frontend/Checkout', [
            'addresses'              => $addresses,
            'bankAccounts'           => $this->bankAccounts(),
            'midtransEnabledMethods' => $this->midtrans->enabledPayments(),
            'faspayMethods'          => $this->faspay->isEnabled() ? $this->faspay->checkoutChannels() : [],
            'paymentGateways'        => [
                'midtrans' => $this->midtrans->isEnabled(),
                'faspay'   => $this->faspay->isEnabled(),
            ],
            'serviceFee'             => (float) \App\Models\StoreSetting::get('service_fee', 0),
        ]);
    }

    public function availableVouchers(): JsonResponse
    {
        $userId = auth()->id();

        $vouchers = Voucher::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota');
            })
            ->select(['id', 'code', 'name', 'description', 'type', 'discount_type', 'discount_value', 'max_discount', 'min_order', 'end_date', 'per_user_limit', 'never_ordered', 'max_registration_days'])
            ->get()
            ->filter(function ($v) use ($userId) {
                // Sembunyikan voucher new-user dari guest
                if (($v->never_ordered || $v->max_registration_days) && ! $userId) {
                    return false;
                }

                if ($userId) {
                    // Sembunyikan voucher never_ordered dari user yang sudah pernah order
                    if ($v->never_ordered) {
                        $hasPaidOrder = \App\Models\Order::where('user_id', $userId)
                            ->whereIn('status', ['paid', 'processing', 'shipping', 'completed'])
                            ->exists();
                        if ($hasPaidOrder) return false;
                    }

                    // Sembunyikan voucher max_registration_days dari user yang sudah lama daftar
                    if ($v->max_registration_days) {
                        $user = \App\Models\User::find($userId);
                        if ($user && $user->created_at->diffInDays(now()) > $v->max_registration_days) {
                            return false;
                        }
                    }

                    // Sembunyikan voucher yang per_user_limit sudah habis
                    if ($v->per_user_limit > 0) {
                        $used = \App\Models\VoucherUsage::where('voucher_id', $v->id)
                            ->where('user_id', $userId)
                            ->count();
                        if ($used >= $v->per_user_limit) return false;
                    }
                }

                return true;
            })
            ->map(fn ($v) => [
                'code'          => $v->code,
                'name'          => $v->name,
                'description'   => $v->description,
                'type'          => $v->type,
                'discount_type' => $v->discount_type,
                'discount_value'=> (float) $v->discount_value,
                'max_discount'  => $v->max_discount ? (float) $v->max_discount : null,
                'min_order'     => $v->min_order ? (float) $v->min_order : null,
                'end_date'      => $v->end_date?->format('d M Y'),
            ])
            ->values();

        return response()->json($vouchers);
    }

    public function getShippingRates(Request $request): JsonResponse
    {
        $request->validate([
            'destination_area_id' => ['nullable', 'string'],
            'destination_city'    => ['nullable', 'string', 'max:100'],
            'weight'              => ['required', 'numeric', 'min:0.01'],
            'item_value'          => ['required', 'numeric', 'min:0'],
        ]);

        $originAreaId      = $this->shipperService->getOriginAreaId();
        $destinationAreaId = $request->destination_area_id;
        $raw               = \App\Models\StoreSetting::allAsArray();
        $insuranceEnabled  = filter_var($raw['shipping_insurance'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Tarif cadangan (harga tetap) hanya kalau Shipper belum dikonfigurasi. Alamat tanpa area
        // Shipper (mis. disimpan sebelum area dicocokkan per kelurahan) harus diperbaiki pembeli,
        // bukan diberi ongkir karangan.
        $message = null;
        if (! $originAreaId) {
            $rates = $this->shipperService->fallbackRates();
        } elseif (! $destinationAreaId) {
            $rates   = [];
            $message = 'Alamat ini belum lengkap untuk pengiriman. Silakan edit alamat dan pilih ulang kecamatan serta kelurahan.';
        } else {
            $rates = $this->shipperService->getRates([
                'origin_area_id'      => $originAreaId,
                'destination_area_id' => $destinationAreaId,
                'weight'              => $request->weight,
                'item_value'          => $request->item_value,
            ]);
            if (empty($rates)) {
                $message = 'Belum ada kurir yang tersedia untuk alamat ini.';
            }
        }

        if (filter_var($raw['internal_delivery_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $area = $raw['internal_delivery_area'] ?? 'all';
            $minOrder = (float) ($raw['internal_delivery_min_order'] ?? 0);
            $showInternal = $minOrder <= 0 || $request->item_value >= $minOrder;

            if ($showInternal && $area === 'jabodetabek' && $request->destination_city) {
                $showInternal = $this->isJabodetabek($request->destination_city);
            } elseif ($showInternal && $area === 'manual' && $request->destination_city) {
                $cities = json_decode($raw['internal_delivery_cities'] ?? '[]', true) ?? [];
                $showInternal = $this->matchesCity($request->destination_city, $cities);
            }

            if ($showInternal) {
                $areaLabel = match ($area) {
                    'jabodetabek' => 'Jabodetabek',
                    'manual'      => 'Kota Tertentu',
                    default       => 'Seluruh Indonesia',
                };
                $rates[] = [
                    'courier'      => 'INTERNAL',
                    'courier_code' => 'internal',
                    'service'      => $raw['internal_delivery_name'] ?? 'Antar Toko',
                    'service_code' => 'internal',
                    'rate_type'    => 'Internal',
                    'price'        => (float) ($raw['internal_delivery_cost'] ?? 0),
                    'etd'          => $raw['internal_delivery_etd'] ?? '',
                    'logo_url'     => null,
                    'rate_id'      => 'internal',
                    'area_label'   => $areaLabel,
                ];
            }
        }

        return response()->json([
            'rates'     => $rates,
            'insurance' => $insuranceEnabled,
            'message'   => $message,
        ]);
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        $request->validate([
            'code'                   => ['required', 'string'],
            'subtotal'               => ['required', 'numeric', 'min:0'],
            'shipping_cost'          => ['nullable', 'numeric', 'min:0'],
            'cart_items'             => ['nullable', 'array'],
            'cart_items.*.product_id'=> ['required', 'string'],
            'cart_items.*.price'     => ['required', 'numeric', 'min:0'],
            'cart_items.*.qty'       => ['required', 'integer', 'min:1'],
        ]);

        $cartItems = $request->cart_items ?? [];

        $result = $this->voucherService->validate(
            $request->code,
            (float) $request->subtotal,
            auth()->id(),
            $cartItems
        );

        if (! $result['valid']) {
            return response()->json(['valid' => false, 'message' => $result['message']], 422);
        }

        $voucher  = $result['voucher'];
        $discount = $result['discount'];

        // Untuk voucher ongkir, hitung diskon aktual menggunakan shipping_cost yang dikirim frontend
        // Gunakan has() + not-null karena filled() menganggap "0" sebagai kosong di PHP
        if ($voucher->type === 'shipping_discount' && $request->has('shipping_cost') && !is_null($request->input('shipping_cost'))) {
            $shippingCost = (float) $request->shipping_cost;
            if ($shippingCost <= 0) {
                return response()->json(['valid' => false, 'message' => 'Voucher ongkir tidak dapat digunakan karena ongkos kirim sudah gratis.'], 422);
            }
            $discount = $voucher->calculateDiscount((float) $request->subtotal, $shippingCost);
        }

        return response()->json([
            'valid'   => true,
            'message' => $result['message'],
            'voucher' => [
                'code'                => $voucher->code,
                'name'                => $voucher->name,
                'type'                => $voucher->type,
                'discount'            => $discount,
                'eligible_product_ids'=> $result['eligible_product_ids'],
                'product_discounts'   => $result['product_discounts'],
            ],
        ]);
    }

    public function store(StoreOrderRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $order = $this->orderService->createFromCheckout(
                $request->validated(),
                auth()->id()
            );

            // Attach affiliate dari cookie referral jika ada
            $refCode = $request->cookie('affiliate_ref');
            if ($refCode) {
                $affiliate = Affiliate::where('referral_code', $refCode)->where('status', 'active')->first();
                if ($affiliate && $affiliate->user_id !== $order->user_id) {
                    $order->update(['affiliate_id' => $affiliate->id]);
                }
                if (\App\Models\StoreSetting::get('affiliate_cookie_reset_after_order', true)) {
                    Cookie::queue(Cookie::forget('affiliate_ref'));
                }
            }

            $email = $order->user?->email ?? $order->guest_email;
            if ($email) {
                Mail::to($email)->queue(new OrderPlacedMail($order));
            }

            $snapToken    = null;
            $midtransMethod = $request->validated()['midtrans_method'] ?? null;

            if ($order->payment_method === 'midtrans') {
                $order->update(['selected_midtrans_method' => $midtransMethod]);

                if ($midtransMethod && ! $this->midtrans->isSnapOnlyMethod($midtransMethod)) {
                    // Pakai timestamp suffix agar tidak collision dengan transaksi lama dari order yang sama
                    $coreOrderId    = $order->order_number . '-' . time();
                    $paymentDetails = $this->midtrans->createCoreCharge($order, $midtransMethod, $coreOrderId);
                    if ($paymentDetails) {
                        $order->update([
                            'midtrans_payment_details' => $paymentDetails,
                            'midtrans_order_id'        => $coreOrderId,
                            'midtrans_payment_type'    => $paymentDetails['type'] ?? $midtransMethod,
                        ]);
                    }
                    // $paymentDetails null berarti gagal di Midtrans — order tetap dibuat, user bisa retry di order detail
                } elseif ($midtransMethod && $this->midtrans->isSnapOnlyMethod($midtransMethod)) {
                    // Metode Snap: credit_card, akulaku, kredivo
                    $snapToken = $this->midtrans->createSnapTokenForMethod($order, $midtransMethod);
                    if ($snapToken) {
                        $order->update([
                            'midtrans_snap_token' => $snapToken,
                            'midtrans_order_id'   => $order->order_number,
                        ]);
                    }
                } else {
                    // Fallback: tidak ada method dipilih, pakai Snap biasa
                    $snapToken = $this->midtrans->createSnapToken($order);
                    if ($snapToken) {
                        $order->update([
                            'midtrans_snap_token' => $snapToken,
                            'midtrans_order_id'   => $order->order_number,
                        ]);
                    }
                }
            }

            // Faspay: VA/minimarket ditampilkan di halaman pesanan, metode lain ke halaman Faspay.
            // Kalau gagal, order tetap dibuat dan pembeli bisa coba lagi di halaman pesanan.
            if ($order->payment_method === 'faspay') {
                $channel = $request->validated()['faspay_channel'] ?? null;
                $order->update(['faspay_channel' => $this->faspay->isAvailableChannel($channel) ? $channel : null]);
                $faspayRedirect = $this->startFaspayTransaction($order);
                if ($faspayRedirect && ! FaspayService::paymentDetails($order)) {
                    return response()->json([
                        'success'      => true,
                        'order_number' => $order->order_number,
                        'order_id'     => $order->id,
                        'redirect'     => $faspayRedirect,
                    ]);
                }
            }

            // Untuk guest order, sertakan token di URL redirect agar halaman bisa diakses
            $isGuest = $order->user_id === null;
            if ($isGuest && $order->access_token) {
                $queryParams = $snapToken ? 'pay=1&token=' . $order->access_token : 'token=' . $order->access_token;
                $redirect = route('orders.show-user', $order->order_number) . '?' . $queryParams;
            } else {
                $redirect = route('orders.show-user', $order->order_number)
                    . ($snapToken ? '?pay=1' : '');
            }

            return response()->json([
                'success'      => true,
                'order_number' => $order->order_number,
                'order_id'     => $order->id,
                'redirect'     => $redirect,
                'snap_token'   => $snapToken,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function showUserOrder(string $orderNumber, Request $request): mixed
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);

        abort_if(! $order, 404);

        // Midtrans redirect dari tombol "Finish/Back to Merchant" — ada query params seperti
        // ?transaction_status=settlement&order_id=xxx&status_code=200
        // Ditangani sebelum access control agar guest bisa diarahkan kembali dengan token
        if ($request->has('transaction_status') && str_starts_with(strtolower($order->payment_method ?? ''), 'midtrans') && $order->status === 'pending') {
            try {
                $this->midtrans->configure();
                $midtransId  = $order->midtrans_order_id ?? $order->order_number;
                $result      = \Midtrans\Transaction::status($midtransId);
                $payload     = json_decode(json_encode($result), true);
                $localStatus = $this->midtrans->resolveLocalStatus($payload);

                $order->update([
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? $order->midtrans_transaction_id,
                    'midtrans_payment_type'   => $payload['payment_type'] ?? $order->midtrans_payment_type,
                ]);

                // Re-fetch sebelum update — webhook mungkin sudah proses duluan
                $order->refresh();
                if ($order->status === 'pending') {
                    if ($localStatus === 'paid') {
                        $order->update(['payment_method' => $this->midtrans->resolvePaymentLabel($payload)]);
                        $this->orderService->updateStatus($order, 'paid', 'Pembayaran dikonfirmasi otomatis via Midtrans.');

                        $email = $order->user?->email ?? $order->guest_email;
                        if ($email) {
                            Mail::to($email)->queue(new \App\Mail\PaymentConfirmedMail($order));
                        }
                    } elseif ($localStatus === 'cancelled') {
                        $this->orderService->updateStatus($order, 'cancelled', 'Pembayaran dibatalkan/kadaluarsa via Midtrans.');
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Midtrans finish redirect status check failed', ['order' => $orderNumber, 'error' => $e->getMessage()]);
            }

            // Redirect ke URL bersih; untuk guest sertakan token agar halaman tetap bisa diakses
            if ($order->user_id === null && $order->access_token) {
                return redirect()->to('/order/' . $orderNumber . '?token=' . $order->access_token);
            }
            return redirect()->route('orders.show-user', $orderNumber);
        }

        // Access control
        if ($order->user_id) {
            if (! auth()->check()) {
                return redirect()->route('login')->with('message', 'Silakan login untuk melihat pesanan ini.');
            }
            if (auth()->id() !== $order->user_id) {
                abort(403);
            }
        } else {
            // Guest order — tolak user yang sedang login, meski punya token
            if (auth()->check()) {
                abort(403);
            }
            $token = $request->query('token');
            if (! $token || ! hash_equals($order->access_token ?? '', $token)) {
                abort(403, 'Link tidak valid atau sudah kadaluarsa. Cek email konfirmasi pesananmu.');
            }
        }

        return Inertia::render('frontend/OrderDetail', [
            'order'                  => $this->formatOrderForUser($order),
            'bankAccounts'           => $this->bankAccounts(),
            'autoOpenPayment'        => $request->boolean('pay'),
            'midtransClientKey'      => $this->midtrans->clientKey(),
            'midtransIsProduction'   => $this->midtrans->isProduction(),
            'midtransEnabledMethods' => $this->midtrans->enabledPayments(),
            'faspayMethods'          => $this->faspay->isEnabled() ? $this->faspay->checkoutChannels() : [],
            'paymentGateways'        => [
                'midtrans' => $this->midtrans->isEnabled(),
                'faspay'   => $this->faspay->isEnabled(),
            ],
        ]);
    }

    public function invoiceUser(string $orderNumber): HttpResponse
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);

        if ($order->user_id) {
            if (! auth()->check()) abort(403);
            if (auth()->id() !== $order->user_id) abort(403);
        } else {
            if (auth()->check()) {
                abort(403);
            }
            $token = request()->query('token');
            if (! $token || ! hash_equals($order->access_token ?? '', $token)) {
                abort(403, 'Link tidak valid atau sudah kadaluarsa.');
            }
        }

        abort_if(
            ! in_array($order->status, ['paid', 'processing', 'shipping', 'completed']),
            403,
            'Invoice hanya tersedia setelah pembayaran dikonfirmasi.'
        );

        $pdf = Pdf::loadView('invoice', ['order' => $order])
            ->setPaper('a4', 'portrait');

        return $pdf->download("Invoice-{$order->order_number}.pdf");
    }

    public function searchShipperArea(Request $request): JsonResponse
    {
        $request->validate([
            'village'  => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'city'     => ['nullable', 'string', 'max:100'],
        ]);

        $areaId = $this->shipperService->resolveAreaId($request->village, $request->district, $request->city ?? '');

        return response()->json(['area_id' => $areaId ?? '']);
    }

    public function resolveSkus(Request $request): JsonResponse
    {
        $request->validate(['product_ids' => ['required', 'array', 'max:50'], 'product_ids.*' => ['string']]);

        $skuMap = ProductSku::whereIn('product_id', $request->product_ids)
            ->orderBy('id')
            ->get()
            ->unique('product_id')
            ->pluck('id', 'product_id');

        return response()->json($skuMap);
    }

    public function syncCartStock(Request $request): JsonResponse
    {
        $request->validate(['sku_ids' => ['required', 'array', 'max:100'], 'sku_ids.*' => ['string']]);

        $activeDiscount = fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
        );

        $skus = ProductSku::whereIn('id', $request->sku_ids)
            ->with(['image', 'attributeValues.attribute', 'discountItems' => $activeDiscount])
            ->get();

        $result = $skus->map(function ($sku) {
            $raw  = (float) $sku->price;
            $di   = $sku->discountItems->first();
            $price = $raw;
            $original = null;
            $label = null;

            if ($di) {
                $price    = $di->type === 'percentage'
                    ? round($raw * (1 - $di->value / 100))
                    : max(0, $raw - (float) $di->value);
                $original = $raw;
                $label    = $di->type === 'percentage'
                    ? '-' . (int) $di->value . '%'
                    : 'Disc ' . number_format($di->value, 0, ',', '.');
            }

            return [
                'id'             => $sku->id,
                'sku_code'       => $sku->sku_code,
                'stock'          => (int) $sku->stock,
                'price'          => $price,
                'original_price' => $original,
                'discount_label' => $label,
                'image'          => $sku->image ? '/storage/' . $sku->image->image_path : null,
                'attributes'     => $sku->attributeValues->map(fn ($av) => [
                    'name'  => $av->attribute?->name ?? '',
                    'value' => $av->value,
                ])->values()->toArray(),
            ];
        })->keyBy('id');

        return response()->json($result);
    }

    public function uploadPaymentProof(UploadPaymentProofRequest $request, string $orderNumber): JsonResponse
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);
        $this->authorizeOrderAccess($order, $request);

        if (! in_array($order->status, ['pending', 'reviewing'])) {
            return response()->json(['message' => 'Pesanan tidak dalam status menunggu pembayaran.'], 422);
        }

        $order = $this->orderService->uploadPaymentProof($order, $request->file('payment_proof'));

        // Ubah status ke "Sedang Ditinjau" setelah bukti pembayaran diupload
        if ($order->status === 'pending') {
            $this->orderService->updateStatus($order, 'reviewing', 'Bukti pembayaran telah diupload, menunggu konfirmasi admin.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diupload. Tim kami akan segera memverifikasi.',
        ]);
    }

    public function checkPayment(Request $request, string $orderNumber): JsonResponse
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);
        $this->authorizeOrderAccess($order, $request);

        if (FaspayService::isFaspayOrder($order)) {
            return response()->json($this->syncFaspayStatus($order));
        }

        if (! str_starts_with(strtolower($order->payment_method ?? ''), 'midtrans')) {
            return response()->json(['success' => false, 'message' => 'Bukan pesanan Midtrans.'], 422);
        }

        if (! in_array($order->status, ['pending', 'reviewing'])) {
            return response()->json(['success' => true, 'status' => $order->status, 'already_paid' => true]);
        }

        try {
            $this->midtrans->configure();
            $midtransId = $order->midtrans_order_id;

            if (! $midtransId) {
                return response()->json(['success' => false, 'message' => 'Tidak ada transaksi Midtrans aktif untuk pesanan ini.'], 422);
            }

            // Retry hingga 3x dengan jeda 1 detik untuk handle race condition antara
            // onSuccess Snap dan Midtrans API yang belum terupdate
            $payload     = [];
            $localStatus = 'pending';
            for ($attempt = 0; $attempt < 3; $attempt++) {
                $result      = \Midtrans\Transaction::status($midtransId);
                $payload     = json_decode(json_encode($result), true);
                $localStatus = $this->midtrans->resolveLocalStatus($payload);
                if ($localStatus === 'paid') break;
                if ($attempt < 2) sleep(1);
            }

            $order->update([
                'midtrans_transaction_id' => $payload['transaction_id'] ?? $order->midtrans_transaction_id,
                'midtrans_payment_type'   => $payload['payment_type'] ?? $order->midtrans_payment_type,
            ]);

            // Re-fetch status terbaru dari DB — webhook mungkin sudah update selama retry sleep
            $order->refresh();
            if (! in_array($order->status, ['pending', 'reviewing'])) {
                return response()->json(['success' => true, 'status' => $order->status, 'already_paid' => true]);
            }

            if ($localStatus === 'paid') {
                $order->update(['payment_method' => $this->midtrans->resolvePaymentLabel($payload)]);
                $this->orderService->updateStatus($order, 'paid', 'Pembayaran dikonfirmasi otomatis via Midtrans.');

                $email = $order->user?->email ?? $order->guest_email;
                if ($email) {
                    \Illuminate\Support\Facades\Mail::to($email)->queue(new \App\Mail\PaymentConfirmedMail($order));
                }
            } elseif ($localStatus === 'cancelled') {
                $this->orderService->updateStatus($order, 'cancelled', 'Pembayaran dibatalkan/kadaluarsa via Midtrans.');
            }

            return response()->json(['success' => true, 'status' => $localStatus]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function changePaymentMethod(Request $request, string $orderNumber): JsonResponse
    {
        $request->validate([
            'payment_type'    => ['required', 'string', 'in:bank_transfer,midtrans,faspay'],
            'midtrans_method' => ['nullable', 'string', 'max:50'],
            'faspay_channel'  => ['nullable', 'string', 'max:8'],
            'bank_name'       => ['nullable', 'string', 'max:100'],
        ]);

        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);
        $this->authorizeOrderAccess($order, $request);

        if ($order->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak dapat diubah metode pembayarannya.'], 422);
        }

        if (($request->payment_type === 'midtrans' && ! $this->midtrans->isEnabled())
            || ($request->payment_type === 'faspay' && ! $this->faspay->isEnabled())) {
            return response()->json(['success' => false, 'message' => 'Metode pembayaran ini sedang tidak tersedia.'], 422);
        }

        // Transaksi Faspay lama dibatalkan supaya tidak bisa dibayar setelah metode diganti.
        $this->cancelActiveFaspayTransaction($order, 'Metode pembayaran diganti pelanggan');

        if ($request->payment_type === 'faspay') {
            $channel = $request->faspay_channel;
            if ($channel && ! $this->faspay->isAvailableChannel($channel)) {
                return response()->json(['success' => false, 'message' => 'Metode pembayaran ini sedang tidak tersedia.'], 422);
            }
            $order->update([
                'payment_method'           => 'faspay',
                'faspay_channel'           => $channel,
                'midtrans_snap_token'      => null,
                'midtrans_order_id'        => null,
                'midtrans_payment_details' => null,
                'selected_midtrans_method' => null,
            ]);
            $redirect = $this->startFaspayTransaction($order);
            if (! $redirect) {
                return response()->json(['success' => false, 'message' => 'Gagal membuat transaksi Faspay. Coba beberapa saat lagi.'], 500);
            }
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status'   => $order->status,
                'note'     => 'Metode pembayaran diubah ke Faspay oleh pelanggan.',
            ]);
            // VA/minimarket: cukup muat ulang halaman pesanan untuk menampilkan nomornya.
            return response()->json([
                'success'      => true,
                'payment_type' => 'faspay',
                'redirect'     => FaspayService::paymentDetails($order->fresh()) ? null : $redirect,
            ]);
        }

        // Expire/cancel transaksi Midtrans lama jika ada.
        // Gunakan midtrans_order_id langsung (tanpa fallback ke order_number) agar
        // tidak mencoba expire transaksi yang tidak ada atau sudah tidak relevan.
        $this->midtrans->configure();
        $currentMidtransId = $order->midtrans_order_id;
        if ($currentMidtransId) {
            try {
                \Midtrans\Transaction::expire($currentMidtransId);
            } catch (\Exception $e) {
                try {
                    \Midtrans\Transaction::cancel($currentMidtransId);
                } catch (\Exception $e2) {
                    Log::info('Midtrans change-payment: expire+cancel skipped', [
                        'order'        => $order->order_number,
                        'midtrans_id'  => $currentMidtransId,
                        'expire_error' => $e->getMessage(),
                        'cancel_error' => $e2->getMessage(),
                    ]);
                }
            }
        }

        if ($request->payment_type === 'bank_transfer') {
            $bankName = $request->bank_name ?? 'Bank';
            $order->update([
                'payment_method'           => "Transfer {$bankName}",
                'midtrans_snap_token'      => null,
                'midtrans_order_id'        => null,
                'midtrans_payment_type'    => null,
                'midtrans_payment_details' => null,
                'selected_midtrans_method' => null,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status'   => $order->status,
                'note'     => 'Metode pembayaran diubah ke Transfer Bank Manual oleh pelanggan.',
            ]);

            return response()->json(['success' => true, 'payment_type' => 'bank_transfer']);
        }

        // Midtrans
        $midtransMethod  = $request->midtrans_method;
        $midtransOrderId = $order->order_number . '-' . time();
        $snapToken       = null;
        $paymentDetails  = null;

        if ($midtransMethod && ! $this->midtrans->isSnapOnlyMethod($midtransMethod)) {
            try {
                $paymentDetails = $this->midtrans->createCoreCharge($order, $midtransMethod, $midtransOrderId);
            } catch (\InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            if (! $paymentDetails) {
                return response()->json(['success' => false, 'message' => 'Gagal membuat transaksi pembayaran baru. Coba beberapa saat lagi.'], 500);
            }
            $order->update([
                'payment_method'           => 'midtrans',
                'midtrans_payment_details' => $paymentDetails,
                'midtrans_order_id'        => $midtransOrderId,
                'midtrans_snap_token'      => null,
                'midtrans_payment_type'    => $paymentDetails['type'] ?? $midtransMethod,
                'selected_midtrans_method' => $midtransMethod,
            ]);
        } else {
            $method    = $midtransMethod ?? null;
            $snapToken = $method
                ? $this->midtrans->createSnapTokenForMethod($order, $method, $midtransOrderId)
                : $this->midtrans->createSnapToken($order, $midtransOrderId);

            if (! $snapToken) {
                return response()->json(['success' => false, 'message' => 'Gagal membuat sesi pembayaran baru. Coba beberapa saat lagi.'], 500);
            }
            $order->update([
                'payment_method'           => 'midtrans',
                'midtrans_snap_token'      => $snapToken,
                'midtrans_order_id'        => $midtransOrderId,
                'midtrans_payment_details' => null,
                'selected_midtrans_method' => $method,
            ]);
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status'   => $order->status,
            'note'     => 'Metode pembayaran diubah oleh pelanggan' . ($midtransMethod ? " ke {$midtransMethod}" : '') . '.',
        ]);

        return response()->json([
            'success'         => true,
            'payment_type'    => 'midtrans',
            'snap_token'      => $snapToken,
            'payment_details' => $paymentDetails,
            'midtrans_method' => $midtransMethod,
        ]);
    }

    public function renewPayment(Request $request, string $orderNumber): JsonResponse
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);
        $this->authorizeOrderAccess($order, $request);

        if ($order->status !== 'pending' || ! str_starts_with(strtolower($order->payment_method ?? ''), 'midtrans')) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak dapat diperbarui.'], 422);
        }

        $midtransOrderId   = $order->order_number . '-' . time();
        $midtransMethod    = $order->selected_midtrans_method;

        // Best-effort: expire/cancel transaksi lama.
        $this->midtrans->configure();
        $currentMidtransId = $order->midtrans_order_id ?? $order->order_number;
        try {
            \Midtrans\Transaction::expire($currentMidtransId);
        } catch (\Exception $e) {
            try {
                \Midtrans\Transaction::cancel($currentMidtransId);
            } catch (\Exception $e2) {
                Log::info('Midtrans renew-payment: expire+cancel skipped', [
                    'order'        => $order->order_number,
                    'midtrans_id'  => $currentMidtransId,
                    'expire_error' => $e->getMessage(),
                    'cancel_error' => $e2->getMessage(),
                ]);
            }
        }

        if ($midtransMethod && ! $this->midtrans->isSnapOnlyMethod($midtransMethod)) {
            // Core API renewal
            $paymentDetails = $this->midtrans->createCoreCharge($order, $midtransMethod, $midtransOrderId);
            if (! $paymentDetails) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui detail pembayaran. Coba beberapa saat lagi.'], 500);
            }

            $order->update([
                'midtrans_payment_details' => $paymentDetails,
                'midtrans_order_id'        => $midtransOrderId,
                'midtrans_payment_type'    => $paymentDetails['type'] ?? $midtransMethod,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status'   => $order->status,
                'note'     => 'Detail pembayaran Midtrans diperbarui oleh pelanggan.',
            ]);

            return response()->json(['success' => true, 'payment_details' => $paymentDetails]);
        }

        // Snap renewal (credit_card, akulaku, kredivo, atau fallback)
        $snapToken = $midtransMethod
            ? $this->midtrans->createSnapTokenForMethod($order, $midtransMethod, $midtransOrderId)
            : $this->midtrans->createSnapToken($order, $midtransOrderId);

        if (! $snapToken) {
            return response()->json(['success' => false, 'message' => 'Gagal membuat token pembayaran. Coba beberapa saat lagi.'], 500);
        }

        $order->update([
            'midtrans_snap_token' => $snapToken,
            'midtrans_order_id'   => $midtransOrderId,
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status'   => $order->status,
            'note'     => 'Token pembayaran Midtrans diperbarui oleh pelanggan.',
        ]);

        return response()->json(['success' => true, 'snap_token' => $snapToken]);
    }

    public function syncTracking(Request $request, string $orderNumber): JsonResponse
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);
        $this->authorizeOrderAccess($order, $request);

        if (! $order->shipper_order_id) {
            return response()->json(['success' => false, 'message' => 'Pesanan belum memiliki data pengiriman dari Shipper.']);
        }

        $detail = $this->shipperService->getOrderDetail($order->shipper_order_id);
        if (empty($detail)) {
            return response()->json(['success' => false, 'message' => 'Gagal mengambil data tracking dari Shipper.']);
        }

        $updates = [];
        $awb = $detail['awb_number'] ?? null;
        if ($awb && ! $order->shipper_awb) {
            $updates['shipper_awb']     = $awb;
            $updates['tracking_number'] = $awb;
        }

        $events = $this->shipperService->parseTrackingEvents($detail);
        if (! empty($events)) {
            $updates['shipper_tracking_events'] = $events;
        }

        if ($updates) {
            $order->update($updates);
            $order->refresh();
        }

        return response()->json([
            'success'          => true,
            'tracking_number'  => $order->tracking_number,
            'shipper_awb'      => $order->shipper_awb,
            'tracking_events'  => $order->shipper_tracking_events ?? [],
        ]);
    }

    public function qrImage(Request $request, string $orderNumber): mixed
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);
        $this->authorizeOrderAccess($order, $request);

        $details = $order->midtrans_payment_details ?? [];
        $qrUrl   = $details['qr_code_url'] ?? null;

        abort_if(! $qrUrl, 404);

        // Fetch gambar QR dari Midtrans dengan server key sebagai Basic Auth username
        $this->midtrans->configure();
        $serverKey = \App\Models\StoreSetting::get('midtrans_server_key')
            ?? env('MIDTRANS_SERVER_KEY', '');

        try {
            $response = \Illuminate\Support\Facades\Http::withBasicAuth($serverKey, '')
                ->timeout(10)
                ->get($qrUrl);

            if (! $response->ok()) {
                abort(404);
            }

            $contentType = $response->header('Content-Type') ?? 'image/png';

            return response($response->body(), 200)
                ->header('Content-Type', $contentType)
                ->header('Cache-Control', 'private, max-age=1800');
        } catch (\Exception $e) {
            abort(503);
        }
    }

    /**
     * Tombol "Bayar Sekarang": pakai transaksi Faspay yang masih berlaku, atau buat baru kalau
     * belum ada / sudah kedaluwarsa (bill_no baru supaya tidak bentrok dengan transaksi lama).
     */
    public function faspayPay(Request $request, string $orderNumber): JsonResponse
    {
        $order = $this->orderService->findByOrderNumber($orderNumber);
        abort_if(! $order, 404);
        $this->authorizeOrderAccess($order, $request);

        if ($order->status !== 'pending' || ! FaspayService::isFaspayOrder($order)) {
            return response()->json(['success' => false, 'message' => 'Pesanan ini tidak menunggu pembayaran Faspay.'], 422);
        }
        if (! $this->faspay->isEnabled()) {
            return response()->json(['success' => false, 'message' => 'Faspay sedang tidak tersedia. Silakan ganti ke transfer bank.'], 422);
        }

        if ($order->faspay_redirect_url && $order->faspay_expired_at?->isFuture()) {
            return response()->json(['success' => true, 'redirect' => $order->faspay_redirect_url]);
        }

        $redirect = $this->startFaspayTransaction($order);

        return $redirect
            ? response()->json(['success' => true, 'redirect' => $redirect])
            : response()->json(['success' => false, 'message' => 'Gagal membuat transaksi Faspay. Coba beberapa saat lagi.'], 500);
    }

    /**
     * Return URL Faspay (terdaftar di Faspay, juga dikirim sebagai return_url). Status TIDAK
     * diambil dari query string (dokumentasi Faspay melarangnya) — dicek ulang lewat Inquiry.
     */
    public function faspayReturn(Request $request): RedirectResponse
    {
        $billNo = (string) $request->query('bill_no', '');
        $order  = $billNo !== '' ? Order::where('faspay_bill_no', $billNo)->first() : null;

        if (! $order) {
            return redirect()->route('home');
        }

        if ($order->status === 'pending') {
            $this->syncFaspayStatus($order);
        }

        $url = route('orders.show-user', $order->order_number);
        return redirect()->to($order->user_id ? $url : $url . '?token=' . $order->access_token);
    }

    /** Buat transaksi Faspay baru untuk order dan simpan sebagai transaksi aktif. */
    private function startFaspayTransaction(Order $order): ?string
    {
        // bill_no pertama = order_number; berikutnya diberi suffix waktu (maks. 32 karakter).
        $billNo = $order->faspay_bill_no ? $order->order_number . '-' . time() : $order->order_number;
        $result = $this->faspay->createTransaction($order, $billNo, $order->faspay_channel);

        if (! $result['success']) {
            return null;
        }

        $order->update([
            'faspay_bill_no'         => $billNo,
            'faspay_trx_id'          => $result['trx_id'],
            'faspay_redirect_url'    => $result['redirect_url'],
            'faspay_expired_at'      => $result['expired_at'],
            'faspay_payment_channel' => null,
        ]);

        // VA/minimarket tidak selalu punya redirect_url; nilai non-null = transaksi berhasil dibuat.
        return $result['redirect_url'] ?? route('orders.show-user', $order->order_number);
    }

    private function cancelActiveFaspayTransaction(Order $order, string $reason): void
    {
        if ($order->faspay_trx_id && ! $this->faspay->cancel($order, $reason)) {
            Log::info('Faspay: pembatalan transaksi lama dilewati', ['order' => $order->order_number, 'bill_no' => $order->faspay_bill_no]);
        }
        $order->update(['faspay_trx_id' => null, 'faspay_redirect_url' => null, 'faspay_expired_at' => null]);
    }

    /** Inquiry ke Faspay lalu terapkan statusnya; dipakai return URL dan "Cek Pembayaran". */
    private function syncFaspayStatus(Order $order): array
    {
        if (! in_array($order->status, ['pending', 'reviewing'])) {
            return ['success' => true, 'status' => $order->status, 'already_paid' => $order->status !== 'cancelled'];
        }

        $data = $this->faspay->inquiry($order);
        if ($data === null) {
            return ['success' => false, 'message' => 'Belum ada transaksi Faspay aktif atau Faspay tidak bisa dihubungi.'];
        }

        $this->faspay->applyPaymentStatus($order, $order->faspay_bill_no, $data['payment_status_code'] ?? null, $data['payment_channel'] ?? null);
        $order->refresh();

        return ['success' => true, 'status' => $order->status, 'payment_status' => $data['payment_status_desc'] ?? null];
    }

    private function authorizeOrderAccess(Order $order, Request $request): void
    {
        if ($order->user_id) {
            if (! auth()->check() || auth()->id() !== $order->user_id) abort(403);
        } else {
            $token = $request->query('token') ?? $request->input('token');
            if (! $token || ! hash_equals($order->access_token ?? '', $token)) abort(403);
        }
    }

    private function formatOrderForUser(Order $order): array
    {
        return [
            'id'               => $order->id,
            'order_number'     => $order->order_number,
            'status'           => $order->status,
            'status_label'     => $order->status_label,
            'payment_method'          => $order->payment_method,
            'payment_proof'           => $order->payment_proof ? '/storage/' . $order->payment_proof : null,
            'midtrans_snap_token'       => $order->status === 'pending' ? $order->midtrans_snap_token : null,
            'midtrans_payment_type'     => $order->midtrans_payment_type,
            'midtrans_payment_details'  => $order->status === 'pending' ? $order->midtrans_payment_details : null,
            'selected_midtrans_method'  => $order->selected_midtrans_method,
            'is_faspay'                 => FaspayService::isFaspayOrder($order),
            'faspay_payment_channel'    => $order->faspay_payment_channel,
            'faspay_channel'            => $order->faspay_channel,
            'faspay_payment_details'    => $order->status === 'pending' ? FaspayService::paymentDetails($order) : null,
            'faspay_expired_at'         => $order->status === 'pending' ? $order->faspay_expired_at?->toIso8601String() : null,
            'courier'          => $order->courier,
            'courier_service'  => $order->courier_service,
            'estimated_days'   => $order->estimated_days,
            'tracking_number'      => $order->tracking_number,
            'shipper_order_id'    => $order->shipper_order_id,
            'shipper_awb'         => $order->shipper_awb,
            'tracking_events'     => $order->shipper_tracking_events ?? [],
            'total_product_price' => (float) $order->total_product_price,
            'shipping_cost'             => (float) $order->shipping_cost,
            'voucher_discount'          => (float) $order->voucher_discount,
            'shipping_voucher_discount' => (float) $order->shipping_voucher_discount,
            'service_fee'               => (float) $order->service_fee,
            'grand_total'               => (float) $order->grand_total,
            'voucher_code'              => $order->voucher_code,
            'shipping_voucher_code'     => $order->shipping_voucher_code,
            'payment_deadline'      => $order->payment_deadline,
            'notes'                 => $order->notes,
            'receiver_name'    => $order->receiver_name,
            'receiver_phone'   => $order->receiver_phone,
            'shipping_address' => $order->shipping_address,
            'created_at'       => $order->created_at->translatedFormat('d F Y, H:i'),
            'address'          => $order->address ? [
                'label'        => $order->address->label,
                'receiver_name'=> $order->address->receiver_name,
                'phone_number' => $order->address->phone_number,
                'full_address' => $order->address->full_address,
                'province'     => $order->address->province,
                'city'         => $order->address->city,
                'district'     => $order->address->district,
                'postal_code'  => $order->address->postal_code,
            ] : null,
            'access_token' => $order->user_id === null ? $order->access_token : null,
            'items' => $order->items->map(fn ($item) => [
                'id'               => $item->id,
                'product_name'     => $item->product_name,
                'sku_code'         => $item->sku_code,
                'product_image'    => $item->product_image
                    ?? ($item->productSku?->image?->image_path
                        ? '/storage/' . $item->productSku->image->image_path
                        : null),
                'quantity'         => $item->quantity,
                'price_at_purchase'=> (float) $item->price_at_purchase,
                'subtotal'         => (float) $item->price_at_purchase * $item->quantity,
                'variant_label'    => $item->productSku?->attributeValues
                    ->map(fn ($v) => $v->attribute->name . ': ' . $v->value)
                    ->join(' / ') ?: null,
                'has_review'       => $item->review !== null,
                'review_id'        => $item->review?->id,
            ])->toArray(),
            'status_histories' => $order->statusHistories->map(fn ($h) => [
                'status'     => $h->status,
                'status_label' => Order::STATUSES[$h->status] ?? $h->status,
                'note'       => $h->note,
                'created_at' => $h->created_at->translatedFormat('d F Y, H:i'),
            ])->toArray(),
        ];
    }

    private function isJabodetabek(string $city): bool
    {
        $keywords = ['jakarta', 'bogor', 'depok', 'tangerang', 'bekasi'];
        $lower = strtolower($city);
        foreach ($keywords as $kw) {
            if (str_contains($lower, $kw)) return true;
        }
        return false;
    }

    private function matchesCity(string $city, array $cities): bool
    {
        $lower = strtolower($city);
        foreach ($cities as $c) {
            if (str_contains($lower, strtolower(trim($c)))) return true;
        }
        return false;
    }

    private function bankAccounts(): array
    {
        $raw = \App\Models\StoreSetting::get('bank_accounts', '[]');
        return is_string($raw) ? json_decode($raw, true) : $raw;
    }
}
