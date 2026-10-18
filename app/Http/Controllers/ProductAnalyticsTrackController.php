<?php

namespace App\Http\Controllers;

use App\Services\ProductAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductAnalyticsTrackController extends Controller
{
    public function __construct(
        protected ProductAnalyticsService $analyticsService
    ) {}

    /**
     * Catat aktivitas pengguna pada produk (view atau cart_add).
     */
    public function track(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|string|exists:products,id',
            'event_type' => 'required|string|in:view,cart_add',
        ]);

        $recorded = $this->analyticsService->recordEvent(
            $validated['product_id'],
            $validated['event_type'],
            $request
        );

        return response()->json([
            'success'  => true,
            'recorded' => $recorded,
        ]);
    }
}
