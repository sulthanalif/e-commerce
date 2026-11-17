<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\StoreSetting;
use App\Notifications\ChatMessageWebPushNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NotificationSettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:setting-notification'),
        ];
    }

    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();

        $settings = [
            'chat_enabled'            => filter_var($raw['chat_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'chat_guest_enabled'      => filter_var($raw['chat_guest_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'pusher_enabled'          => filter_var($raw['pusher_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'pusher_app_id'           => $raw['pusher_app_id'] ?? env('PUSHER_APP_ID', ''),
            'pusher_app_key'          => $raw['pusher_app_key'] ?? env('PUSHER_APP_KEY', ''),
            'pusher_app_secret'       => $raw['pusher_app_secret'] ?? env('PUSHER_APP_SECRET', ''),
            'pusher_app_cluster'      => $raw['pusher_app_cluster'] ?? env('PUSHER_APP_CLUSTER', 'ap1'),
            'chat_idle_close_hours'   => (int) ($raw['chat_idle_close_hours'] ?? 24),
            'chat_guest_cookie_days'  => (int) ($raw['chat_guest_cookie_days'] ?? 30),
            'chat_notif_target'       => $raw['chat_notif_target'] ?? 'staff_only',
            'webpush_enabled'         => filter_var($raw['webpush_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'webpush_vapid_public_key' => $raw['webpush_vapid_public_key'] ?? env('VAPID_PUBLIC_KEY', ''),
        ];

        return Inertia::render('settings/Notification', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'chat_enabled'            => ['boolean'],
            'chat_guest_enabled'      => ['boolean'],
            'pusher_enabled'          => ['boolean'],
            'pusher_app_id'           => ['nullable', 'string', 'max:100'],
            'pusher_app_key'          => ['nullable', 'string', 'max:100'],
            'pusher_app_secret'       => ['nullable', 'string', 'max:100'],
            'pusher_app_cluster'      => ['nullable', 'string', 'max:50'],
            'chat_idle_close_hours'   => ['required', 'integer', 'min:0', 'max:720'],
            'chat_guest_cookie_days'  => ['required', 'integer', 'min:1', 'max:365'],
            'chat_notif_target'       => ['required', 'in:staff_only,staff_and_customer'],
            'webpush_enabled'         => ['boolean'],
            'webpush_vapid_public_key' => ['nullable', 'string'],
        ]);

        StoreSetting::set('chat_enabled', $validated['chat_enabled'] ? '1' : '0');
        StoreSetting::set('chat_guest_enabled', $validated['chat_guest_enabled'] ? '1' : '0');
        StoreSetting::set('pusher_enabled', $validated['pusher_enabled'] ? '1' : '0');
        StoreSetting::set('pusher_app_id', $validated['pusher_app_id'] ?? '');
        StoreSetting::set('pusher_app_key', $validated['pusher_app_key'] ?? '');
        if (!empty($validated['pusher_app_secret'])) {
            StoreSetting::set('pusher_app_secret', $validated['pusher_app_secret']);
        }
        StoreSetting::set('pusher_app_cluster', $validated['pusher_app_cluster'] ?? 'ap1');
        StoreSetting::set('chat_idle_close_hours', (string) $validated['chat_idle_close_hours']);
        StoreSetting::set('chat_guest_cookie_days', (string) $validated['chat_guest_cookie_days']);
        StoreSetting::set('chat_notif_target', $validated['chat_notif_target']);
        StoreSetting::set('webpush_enabled', $validated['webpush_enabled'] ? '1' : '0');
        if (isset($validated['webpush_vapid_public_key'])) {
            StoreSetting::set('webpush_vapid_public_key', $validated['webpush_vapid_public_key']);
        }

        return back()->with('success', 'Setelan notifikasi dan realtime chat berhasil disimpan.');
    }

    public function testPusher(Request $request): JsonResponse
    {
        $appId = $request->input('pusher_app_id') ?: StoreSetting::get('pusher_app_id', env('PUSHER_APP_ID'));
        $appKey = $request->input('pusher_app_key') ?: StoreSetting::get('pusher_app_key', env('PUSHER_APP_KEY'));
        $appSecret = $request->input('pusher_app_secret') ?: StoreSetting::get('pusher_app_secret', env('PUSHER_APP_SECRET'));
        $cluster = $request->input('pusher_app_cluster') ?: StoreSetting::get('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap1'));

        if (!$appId || !$appKey || !$appSecret) {
            return response()->json([
                'success' => false,
                'message' => 'Kredensial Pusher (App ID, Key, dan Secret) wajib diisi untuk melakukan pengujian.',
            ], 422);
        }

        try {
            // Cek otentikasi REST API Pusher secara native tanpa perlu library eksternal
            $host = "api-{$cluster}.pusher.com";
            $path = "/apps/{$appId}/channels";
            $time = time();
            $authMethod = 'GET';

            $queryParams = [
                'auth_key' => $appKey,
                'auth_timestamp' => $time,
                'auth_version' => '1.0',
            ];
            ksort($queryParams);
            $queryString = http_build_query($queryParams);

            $stringToSign = "{$authMethod}\n{$path}\n{$queryString}";
            $signature = hash_hmac('sha256', $stringToSign, $appSecret);
            $fullUrl = "https://{$host}{$path}?{$queryString}&auth_signature={$signature}";

            $response = Http::timeout(6)->get($fullUrl);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => "Koneksi ke Pusher Cluster '{$cluster}' berhasil terhubung!",
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal terhubung ke Pusher. Pastikan App ID, Key, Secret, dan Cluster valid: ' . $response->body(),
            ], 400);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungi server Pusher: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function testWebPush(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Anda harus login untuk menguji Web Push.',
            ], 401);
        }

        $subsCount = $user->pushSubscriptions()->count();
        if ($subsCount === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Browser ini belum mendaftarkan langganan push (Push Subscription). Izinkan notifikasi terlebih dahulu pada browser.',
            ], 400);
        }

        try {
            $session = ChatSession::latest('id')->first();
            if (! $session) {
                $session = new ChatSession([
                    'id'            => (string) Str::ulid(),
                    'customer_name' => 'Uji Coba Sistem',
                    'status'        => ChatSession::STATUS_OPEN,
                ]);
            }

            $message = new ChatMessage([
                'id'              => (string) Str::ulid(),
                'chat_session_id' => $session->id,
                'customer_name'   => 'Uji Coba Sistem',
                'body'            => 'Halo! Ini adalah notifikasi pengujian Web Push dari server Jaya PC Jakarta.',
                'is_admin'        => false,
            ]);

            NotificationFacade::send($user, new ChatMessageWebPushNotification($session, $message));

            return response()->json([
                'success' => true,
                'message' => 'Notifikasi Web Push berhasil dikirim oleh server ke Service Worker browser Anda!',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim Web Push: ' . $e->getMessage(),
            ], 500);
        }
    }
}
