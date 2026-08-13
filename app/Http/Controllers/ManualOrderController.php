<?php

namespace App\Http\Controllers;

use App\Support\SearchTerms;
use App\Http\Requests\StoreManualOrderRequest;
use App\Mail\OrderPlacedMail;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\ProductSku;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ManualOrderController extends Controller
{
    public function __construct(
        private OrderService   $orderService,
        private VoucherService $voucherService,
        private MidtransService $midtrans,
    ) {}

    public function create(): Response
    {
        $authUser = auth()->user();
        $isSales  = $authUser->hasRole('sales');

        $salesUsers = $isSales
            ? collect()
            : User::role('sales')->select('id', 'name', 'email')->orderBy('name')->get();

        // Label map untuk metode Midtrans
        $midtransLabelMap = [
            'bca_va'      => 'Virtual Account BCA',
            'bni_va'      => 'Virtual Account BNI',
            'bri_va'      => 'Virtual Account BRI',
            'cimb_va'     => 'Virtual Account CIMB Niaga',
            'permata_va'  => 'Virtual Account Permata',
            'other_va'    => 'Virtual Account Lainnya',
            'gopay'       => 'GoPay',
            'shopeepay'   => 'ShopeePay',
            'qris'        => 'QRIS',
            'credit_card' => 'Kartu Kredit / Debit',
            'indomaret'   => 'Indomaret',
            'alfamart'    => 'Alfamart',
            'akulaku'     => 'Akulaku',
            'kredivo'     => 'Kredivo',
        ];

        $enabledMidtrans = collect($this->midtrans->enabledPayments())
            ->map(fn ($code) => [
                'value' => 'midtrans_' . $code,
                'label' => $midtransLabelMap[$code] ?? ucfirst(str_replace('_', ' ', $code)),
                'code'  => $code,
            ])
            ->values()
            ->all();

        return Inertia::render('orders/Create', [
            'salesUsers'      => $salesUsers,
            'isSales'         => $isSales,
            'authSalesId'     => $isSales ? $authUser->id : null,
            'bankAccounts'    => $this->bankAccounts(),
            'midtransMethods' => $enabledMidtrans,
        ]);
    }

    private function bankAccounts(): array
    {
        $raw = StoreSetting::get('bank_accounts', '[]');
        return is_string($raw) ? json_decode($raw, true) : ($raw ?? []);
    }

    public function store(StoreManualOrderRequest $request): RedirectResponse
    {
        $isAdmin         = auth()->user()?->hasAnyRole(['admin', 'superadmin']) ?? false;
        $paymentMethod   = $request->validated()['payment_method'] ?? '';
        $isMidtrans      = str_starts_with(strtolower($paymentMethod), 'midtrans');

        $order = $this->orderService->createManualOrder(
            $request->validated(),
            auth()->id(),
            $isAdmin
        );

        // ── Bank transfer: upload bukti jika ada ──────────────────────────────
        if (! $isMidtrans && $request->hasFile('payment_proof')) {
            $this->orderService->uploadPaymentProof($order, $request->file('payment_proof'));

            $note   = $isAdmin
                ? 'Bukti pembayaran diupload dan dikonfirmasi langsung oleh admin.'
                : 'Bukti pembayaran diupload oleh sales, menunggu konfirmasi admin.';
            $status = $isAdmin ? 'paid' : 'reviewing';

            $this->orderService->updateStatus($order, $status, $note, auth()->id());
            $order->refresh();
        }

        // ── Midtrans: Core API untuk VA/QRIS/e-wallet/minimarket; Snap untuk kartu kredit/paylater ──
        if ($isMidtrans) {
            // Extract method code: 'midtrans_bca_va' → 'bca_va'
            $methodCode = str_starts_with(strtolower($paymentMethod), 'midtrans_')
                ? substr(strtolower($paymentMethod), 9)
                : strtolower($paymentMethod);

            // Metode yang HANYA bisa via Snap (butuh redirect/iframe untuk input kartu/KTP)
            $snapOnlyMethods = ['credit_card', 'akulaku', 'kredivo'];

            try {
                if (in_array($methodCode, $snapOnlyMethods)) {
                    $snapToken = $this->midtrans->createSnapTokenForMethod($order, $methodCode, $order->order_number);
                    if ($snapToken) {
                        $order->update([
                            'midtrans_snap_token'      => $snapToken,
                            'midtrans_order_id'        => $order->order_number,
                            'selected_midtrans_method' => $methodCode,
                        ]);
                    }
                } else {
                    // Core API → langsung dapat nomor VA / QR code / kode bayar
                    $paymentDetails = $this->midtrans->createCoreCharge($order, $methodCode, $order->order_number);
                    if ($paymentDetails) {
                        $order->update([
                            'midtrans_payment_details'  => $paymentDetails,
                            'midtrans_order_id'         => $order->order_number,
                            'midtrans_payment_type'     => $paymentDetails['type'] ?? $methodCode,
                            'midtrans_transaction_id'   => $paymentDetails['transaction_id'] ?? null,
                            'selected_midtrans_method'  => $methodCode,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('ManualOrder Midtrans charge failed', [
                    'order'  => $order->order_number,
                    'method' => $methodCode,
                    'error'  => $e->getMessage(),
                ]);
            }
        }

        // Kirim email konfirmasi ke pelanggan
        $order->refresh();
        $email = $order->user?->email ?? $order->guest_email;
        if ($email) {
            Mail::to($email)->queue(new OrderPlacedMail($order));
        }

        ActivityLog::record('order', 'create', "Membuat pesanan manual #{$order->order_number}", Order::class, $order->id, $order->order_number);

        return redirect()
            ->route('transactions.orders.show', $order->id)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat.");
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $q = $request->string('q')->trim();

        if ($q->isEmpty()) {
            return response()->json([]);
        }

        $users = User::with(['address' => fn ($q) => $q->where('is_default', true)])
            ->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['admin', 'superadmin', 'sales']))
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%");
            })
            ->limit(10)
            ->get()
            ->map(fn ($user) => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'phone' => $user->address?->phone_number ?? null,
                'address' => $user->address ? [
                    'receiver_name'  => $user->address->receiver_name,
                    'phone_number'   => $user->address->phone_number,
                    'province'       => $user->address->province,
                    'city'           => $user->address->city,
                    'district'       => $user->address->district,
                    'postal_code'    => $user->address->postal_code,
                    'full_address'   => $user->address->full_address,
                    'shipper_area_id'=> $user->address->shipper_area_id,
                ] : null,
            ]);

        return response()->json($users);
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $q = $request->string('q')->trim();

        $skus = ProductSku::with(['image', 'product.images', 'discountItems' => fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
                ->where('is_active', true)
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now())
            )])
            // Pencarian per kata, sama seperti katalog. Tiap kata dibungkus grup
            // sendiri — versi lama menulis where()->orWhereHas() tanpa closure,
            // sehingga SQL-nya jadi `sku_code LIKE ? OR (produk cocok AND stock > 0)`
            // dan SKU stok habis yang kodenya cocok tetap ikut terbawa.
            ->tap(function ($query) use ($q) {
                foreach (SearchTerms::split($q) as $term) {
                    $like = "%{$term}%";
                    $query->where(function ($sq) use ($like) {
                        $sq->where('sku_code', 'like', $like)
                           ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', $like));
                    });
                }
            })
            ->where('stock', '>', 0)
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->map(function ($sku) {
                $basePrice  = (float) $sku->price;
                $discItem   = $sku->discountItems->first();
                $finalPrice = $basePrice;
                $discountLabel = null;

                if ($discItem) {
                    if ($discItem->type === 'percentage') {
                        $finalPrice    = round($basePrice * (1 - $discItem->value / 100));
                        $discountLabel = '-' . (int) $discItem->value . '%';
                    } else {
                        $finalPrice    = max(0, $basePrice - (float) $discItem->value);
                        $discountLabel = '-Rp ' . number_format($discItem->value, 0, ',', '.');
                    }
                }

                return [
                    'sku_id'         => $sku->id,
                    'sku_code'       => $sku->sku_code,
                    'name'           => $sku->product->name,
                    'price'          => $finalPrice,
                    'original_price' => $discItem ? $basePrice : null,
                    'discount_label' => $discountLabel,
                    'stock'          => $sku->stock,
                    'image'          => $sku->image?->image_path
                        ? '/storage/' . $sku->image->image_path
                        : ($sku->product->images->first()?->image_path
                            ? '/storage/' . $sku->product->images->first()->image_path
                            : null),
                    'attributes'     => $sku->attributes ?? [],
                ];
            });

        return response()->json($skus);
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        $request->validate([
            'code'     => ['required', 'string'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $isAdmin = auth()->user()?->hasAnyRole(['admin', 'superadmin']) ?? false;

        $result = $this->voucherService->validate(
            $request->code, (float) $request->subtotal, null, [], false, $isAdmin
        );

        if (! $result['valid']) {
            return response()->json(['valid' => false, 'message' => $result['message']], 422);
        }

        $voucher  = $result['voucher'];
        $discount = $voucher->calculateDiscount((float) $request->subtotal);

        return response()->json([
            'valid'   => true,
            'voucher' => [
                'code'     => $voucher->code,
                'name'     => $voucher->name,
                'type'     => $voucher->type,
                'discount' => $discount,
            ],
        ]);
    }
}
