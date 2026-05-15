<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderTrackingController extends Controller
{
    public function index(Request $request)
    {
        $order = null;
        $error = null;

        if ($request->filled('order_number')) {
            $order = Order::where('order_number', trim($request->order_number))
                ->with(['items.productSku', 'address'])
                ->first();

            if (! $order) {
                $error = 'Nomor pesanan tidak ditemukan. Pastikan kamu memasukkan nomor pesanan yang benar.';
            }
        }

        return Inertia::render('frontend/TrackOrder', [
            'order' => $order,
            'error' => $error,
            'query' => $request->order_number ?? '',
        ]);
    }
}
