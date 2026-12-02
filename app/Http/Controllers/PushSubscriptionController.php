<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint'    => ['required', 'string', 'max:500'],
            'keys.auth'   => ['nullable', 'string'],
            'keys.p256dh' => ['nullable', 'string'],
            'encoding'    => ['nullable', 'string'],
        ]);

        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $endpoint = $validated['endpoint'];
        $key = $validated['keys']['p256dh'] ?? null;
        $token = $validated['keys']['auth'] ?? null;
        $encoding = $validated['encoding'] ?? 'aes128gcm';

        $user->updatePushSubscription($endpoint, $key, $token, $encoding);

        return response()->json([
            'success' => true,
            'message' => 'Langganan notifikasi Web Push berhasil disimpan.',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string'],
        ]);

        $user = $request->user();
        if ($user) {
            $user->deletePushSubscription($validated['endpoint']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Langganan notifikasi Web Push berhasil dihapus.',
        ]);
    }
}
