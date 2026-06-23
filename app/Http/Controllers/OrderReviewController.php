<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderReviewController extends Controller
{
    public function store(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)->first();

        if (! $order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ($order->status !== 'completed') {
            return response()->json(['message' => 'Ulasan hanya bisa diberikan untuk pesanan yang sudah selesai.'], 422);
        }

        // Cek kepemilikan
        if ($order->user_id) {
            if (! auth()->check() || auth()->id() !== $order->user_id) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }
        } else {
            if (auth()->check()) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }
            $token = $request->input('token');
            if (! $token || ! hash_equals($order->access_token ?? '', $token)) {
                return response()->json(['message' => 'Token tidak valid.'], 403);
            }
        }

        $validated = $request->validate([
            'order_item_id' => ['required', 'string'],
            'rating'        => ['required', 'integer', 'min:1', 'max:5'],
            'body'          => ['required', 'string', 'min:10', 'max:2000'],
            'media'         => ['nullable', 'array', 'max:5'],
            'media.*'       => ['file', 'max:15360', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,avi,webm'],
        ]);

        // Pastikan item milik order ini
        $item = OrderItem::where('id', $validated['order_item_id'])
            ->where('order_id', $order->id)
            ->with('productSku.product')
            ->first();

        if (! $item) {
            return response()->json(['message' => 'Item tidak ditemukan dalam pesanan ini.'], 422);
        }

        // Cek sudah pernah diulas
        if (ProductReview::where('order_item_id', $item->id)->exists()) {
            return response()->json(['message' => 'Produk ini sudah pernah diulas.'], 422);
        }

        $productId = $item->productSku?->product_id;

        if (! $productId) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 422);
        }

        // Upload media files
        $mediaPaths = [];
        foreach ($request->file('media', []) as $file) {
            $path = $file->store('review-media', 'public');
            $isVideo = str_starts_with($file->getMimeType(), 'video/');
            $mediaPaths[] = [
                'path' => $path,
                'type' => $isVideo ? 'video' : 'image',
                'name' => basename($path),
            ];
        }

        $autoApprove = StoreSetting::get('review_auto_approve', '1') === '1';

        ProductReview::create([
            'product_id'    => $productId,
            'order_item_id' => $item->id,
            'user_id'       => auth()->id(),
            'name'          => auth()->user()?->name ?? $order->receiver_name,
            'email'         => auth()->user()?->email ?? $order->guest_email,
            'rating'        => $validated['rating'],
            'body'          => $validated['body'],
            'media'         => $mediaPaths ?: null,
            'is_approved'   => $autoApprove,
        ]);

        $message = $autoApprove
            ? 'Ulasan berhasil dikirim. Terima kasih!'
            : 'Ulasan berhasil dikirim dan sedang menunggu persetujuan.';

        return response()->json(['message' => $message]);
    }
}
