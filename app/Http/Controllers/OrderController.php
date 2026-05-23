<?php

namespace App\Http\Controllers;

use App\Jobs\SyncShipperOrderStatus;
use App\Mail\OrderCancelledMail;
use App\Mail\OrderCompletedMail;
use App\Mail\OrderProcessingMail;
use App\Mail\OrderShippedMail;
use App\Mail\PaymentConfirmedMail;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ShipperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private OrderService   $service,
        private ShipperService $shipper,
    ) {}

    // ── Admin ─────────────────────────────────────────────────────────

    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'search']);
        $orders  = $this->service->adminPaginate($filters, 20);

        return Inertia::render('orders/Index', [
            'orders'  => $orders->through(fn ($o) => [
                'id'             => $o->id,
                'order_number'   => $o->order_number,
                'status'         => $o->status,
                'status_label'   => $o->status_label,
                'grand_total'    => (float) $o->grand_total,
                'payment_method' => $o->payment_method,
                'courier'        => $o->courier,
                'courier_service'=> $o->courier_service,
                'receiver_name'  => $o->receiver_name,
                'receiver_phone' => $o->receiver_phone,
                'user'           => $o->user ? ['name' => $o->user->name, 'email' => $o->user->email] : null,
                'created_at'     => $o->created_at->translatedFormat('d M Y, H:i'),
                'paid_at'        => $o->paid_at?->translatedFormat('d M Y'),
            ]),
            'filters' => $filters,
        ]);
    }

    public function show(int $id): Response
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        return Inertia::render('orders/Show', [
            'order'    => $this->formatOrder($order),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(Order::STATUSES))],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        $this->service->updateStatus($order, $request->status, $request->note, auth()->id());

        // Auto-create Shipper shipment when order moves to processing
        $shipperWarning = null;
        if ($request->status === 'processing' && ! $order->shipper_order_id) {
            $order->load('items', 'address');
            $result = $this->shipper->createOrderForOrder($order);
            if ($result['success']) {
                $order->update([
                    'shipper_order_id' => $result['order_id'],
                    'shipper_awb'      => $result['awb'] ?? null,
                    'tracking_number'  => $result['awb'] ?? $order->tracking_number,
                ]);
            } else {
                $shipperWarning = 'Pesanan diproses, tapi gagal membuat pengiriman di Shipper: ' . $result['message'];
                Log::warning('Shipper createOrderForOrder failed', ['order' => $order->order_number, 'reason' => $result['message']]);
            }
        }

        // Dispatch Shipper sync job when order is in shipping status
        if ($request->status === 'shipping' && $order->shipper_order_id) {
            SyncShipperOrderStatus::dispatch($order->id)->delay(now()->addHours(2));
        }

        $email = $order->user?->email ?? $order->guest_email;
        if ($email) {
            match ($request->status) {
                'paid'       => Mail::to($email)->queue(new PaymentConfirmedMail($order)),
                'processing' => Mail::to($email)->queue(new OrderProcessingMail($order)),
                'shipping'   => Mail::to($email)->queue(new OrderShippedMail($order)),
                'completed'  => Mail::to($email)->queue(new OrderCompletedMail($order)),
                'cancelled'  => Mail::to($email)->queue(new OrderCancelledMail($order)),
                default      => null,
            };
        }

        $message = $shipperWarning ?? 'Status pesanan berhasil diperbarui.';
        return back()->with($shipperWarning ? 'error' : 'success', $message);
    }

    public function updateShipping(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
            'courier'         => ['nullable', 'string', 'max:50'],
            'courier_service' => ['nullable', 'string', 'max:50'],
            'estimated_days'  => ['nullable', 'string', 'max:50'],
            'shipper_awb'     => ['nullable', 'string', 'max:100'],
        ]);

        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        $this->service->updateShipping($order, $request->only([
            'tracking_number', 'courier', 'courier_service', 'estimated_days', 'shipper_awb',
        ]));

        return back()->with('success', 'Informasi pengiriman berhasil disimpan.');
    }

    public function syncShipper(int $id): RedirectResponse
    {
        $order = $this->service->findById($id);
        abort_if(! $order, 404);

        if (! $order->shipper_order_id) {
            return back()->with('error', 'Order ini belum memiliki Shipper Order ID.');
        }

        SyncShipperOrderStatus::dispatchSync($order->id);

        return back()->with('success', 'Sinkronisasi status dari Shipper selesai.');
    }

    // ── User (order history) ──────────────────────────────────────────

    public function userIndex(): Response
    {
        $orders = $this->service->userPaginate(auth()->id(), 10);

        return Inertia::render('frontend/OrderHistory', [
            'orders'   => $orders->through(fn ($o) => [
                'id'           => $o->id,
                'order_number' => $o->order_number,
                'status'       => $o->status,
                'status_label' => $o->status_label,
                'grand_total'  => (float) $o->grand_total,
                'item_count'   => $o->items->count(),
                'first_item'   => $o->items->first() ? [
                    'name'  => $o->items->first()->product_name,
                    'image' => $o->items->first()->product_image,
                ] : null,
                'created_at'   => $o->created_at->translatedFormat('d M Y'),
            ]),
        ]);
    }

    private function formatOrder(Order $order): array
    {
        return [
            'id'               => $order->id,
            'order_number'     => $order->order_number,
            'status'           => $order->status,
            'status_label'     => $order->status_label,
            'payment_method'   => $order->payment_method,
            'payment_proof'    => $order->payment_proof ? '/storage/' . $order->payment_proof : null,
            'courier'          => $order->courier,
            'courier_service'  => $order->courier_service,
            'estimated_days'   => $order->estimated_days,
            'tracking_number'  => $order->tracking_number,
            'shipper_order_id' => $order->shipper_order_id,
            'shipper_awb'      => $order->shipper_awb,
            'total_product_price' => (float) $order->total_product_price,
            'shipping_cost'    => (float) $order->shipping_cost,
            'voucher_discount' => (float) $order->voucher_discount,
            'grand_total'      => (float) $order->grand_total,
            'voucher_code'          => $order->voucher_code,
            'shipping_voucher_code' => $order->shipping_voucher_code,
            'notes'                 => $order->notes,
            'receiver_name'    => $order->receiver_name,
            'receiver_phone'   => $order->receiver_phone,
            'shipping_address' => $order->shipping_address,
            'created_at'       => $order->created_at->translatedFormat('d F Y, H:i'),
            'user'             => $order->user ? [
                'id'    => $order->user->id,
                'name'  => $order->user->name,
                'email' => $order->user->email,
            ] : null,
            'address'          => $order->address ? [
                'label'         => $order->address->label,
                'receiver_name' => $order->address->receiver_name,
                'phone_number'  => $order->address->phone_number,
                'full_address'  => $order->address->full_address,
                'province'      => $order->address->province,
                'city'          => $order->address->city,
                'district'      => $order->address->district,
                'postal_code'   => $order->address->postal_code,
            ] : null,
            'items'            => $order->items->map(fn ($item) => [
                'id'                => $item->id,
                'product_name'      => $item->product_name,
                'sku_code'          => $item->sku_code,
                'product_image'     => $item->product_image,
                'quantity'          => $item->quantity,
                'price_at_purchase' => (float) $item->price_at_purchase,
                'subtotal'          => (float) $item->price_at_purchase * $item->quantity,
                'sku'               => $item->productSku ? [
                    'id'       => $item->productSku->id,
                    'product'  => $item->productSku->product?->name,
                ] : null,
            ])->toArray(),
            'status_histories' => $order->statusHistories->map(fn ($h) => [
                'status'       => $h->status,
                'status_label' => Order::STATUSES[$h->status] ?? $h->status,
                'note'         => $h->note,
                'created_by'   => $h->creator?->name ?? 'Sistem',
                'created_at'   => $h->created_at->translatedFormat('d F Y, H:i'),
            ])->toArray(),
        ];
    }
}
