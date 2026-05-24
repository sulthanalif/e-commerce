<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreManualOrderRequest;
use App\Models\ProductSku;
use App\Models\User;
use App\Services\OrderService;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ManualOrderController extends Controller
{
    public function __construct(
        private OrderService   $orderService,
        private VoucherService $voucherService,
    ) {}

    public function create(): Response
    {
        $authUser  = auth()->user();
        $isSales   = $authUser->hasRole('sales');

        $salesUsers = $isSales
            ? collect()
            : User::role('sales')->select('id', 'name', 'email')->orderBy('name')->get();

        return Inertia::render('orders/Create', [
            'salesUsers'       => $salesUsers,
            'isSales'          => $isSales,
            'authSalesId'      => $isSales ? $authUser->id : null,
        ]);
    }

    public function store(StoreManualOrderRequest $request): RedirectResponse
    {
        $order = $this->orderService->createManualOrder(
            $request->validated(),
            auth()->id()
        );

        return redirect()
            ->route('transactions.orders.show', $order->id)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat.");
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $q = $request->string('q')->trim();

        $skus = ProductSku::with('product.images')
            ->when($q, fn ($query) => $query->where('sku_code', 'like', "%{$q}%")
                ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$q}%"))
            )
            ->where('stock', '>', 0)
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->map(fn ($sku) => [
                'sku_id'    => $sku->id,
                'sku_code'  => $sku->sku_code,
                'name'      => $sku->product->name,
                'price'     => (float) $sku->price,
                'stock'     => $sku->stock,
                'image'     => $sku->product->images->first()?->image_path
                    ? '/storage/' . $sku->product->images->first()->image_path
                    : null,
                'attributes'=> $sku->attributes ?? [],
            ]);

        return response()->json($skus);
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        $request->validate([
            'code'     => ['required', 'string'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $result = $this->voucherService->validate($request->code, (float) $request->subtotal, null);

        if (! $result['valid']) {
            return response()->json(['valid' => false, 'message' => $result['message']], 422);
        }

        $voucher  = $result['voucher'];
        $discount = $voucher->calculateDiscount((float) $request->subtotal);

        return response()->json([
            'valid'    => true,
            'voucher'  => [
                'code'     => $voucher->code,
                'name'     => $voucher->name,
                'type'     => $voucher->type,
                'discount' => $discount,
            ],
        ]);
    }
}
