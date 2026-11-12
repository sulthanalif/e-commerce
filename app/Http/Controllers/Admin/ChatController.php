<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkChatActionRequest;
use App\Http\Requests\CloseChatSessionRequest;
use App\Http\Requests\SendChatMessageRequest;
use App\Models\ChatSession;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Inbox chat untuk admin & sales (permission chat-page).
 * Mendukung sistem potting (klaim antrean, chat saya, supervisi atasan).
 */
class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index(Request $request)
    {
        $canManage = $request->user()->can('chat-manage');

        return Inertia::render('chat/Index', [
            'pusher' => [
                'enabled' => filter_var(\App\Models\StoreSetting::get('pusher_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'key'     => \App\Models\StoreSetting::get('pusher_app_key', env('PUSHER_APP_KEY', '')),
                'cluster' => \App\Models\StoreSetting::get('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap1')),
            ],
            'vapidPublicKey' => \App\Models\StoreSetting::get('webpush_vapid_public_key', env('VAPID_PUBLIC_KEY', '')),
            'staffList'      => $canManage ? $this->chat->eligibleStaff() : [],
            'canManage'      => $canManage,
        ]);
    }

    public function inbox(Request $request)
    {
        $data = $request->validate([
            'status'   => ['nullable', 'in:open,closed,spam,trashed'],
            'awaiting' => ['nullable', 'boolean'],
            'q'        => ['nullable', 'string', 'max:100'],
            'scope'    => ['nullable', 'in:all,mine,unassigned,staff'],
            'staff_id' => ['nullable', 'string', 'max:26'],
        ]);

        if (in_array($data['status'] ?? 'open', ['spam', 'trashed'], true)) {
            abort_unless($request->user()->can('chat-manage'), 403);
        }

        $defaultScope = $request->user()->can('chat-manage') ? 'all' : 'mine';
        $scope = $data['scope'] ?? $defaultScope;

        return response()->json([
            'sessions' => $this->chat->inbox(
                $data['status'] ?? 'open',
                (bool) ($data['awaiting'] ?? false),
                $data['q'] ?? null,
                $scope,
                $data['staff_id'] ?? null,
                $request->user()
            ),
            'counts'   => $this->chat->awaitingCounts($request->user()),
            'awaiting' => $this->chat->awaitingCounts($request->user())['total'],
        ]);
    }

    public function show(Request $request, ChatSession $session)
    {
        // Sesi spam dan terhapus hanya untuk atasan.
        if ($session->trashed() || $session->status === ChatSession::STATUS_SPAM) {
            abort_unless($request->user()->can('chat-manage'), 404);
        }

        // Potting rule: staf biasa hanya boleh membuka chat antrean bebas atau chat yang dipegang dirinya.
        if ($session->assigned_to && $session->assigned_to !== $request->user()->id && ! $request->user()->can('chat-manage')) {
            abort(403, 'Sesi chat ini sedang ditangani oleh staf lain.');
        }

        $this->chat->markReadByAdmin($session);

        return response()->json([
            'session'  => $this->chat->presentSession($session->refresh(), $request->user()),
            'messages' => $this->chat->messagesAfter($session, null),
            'customer' => $this->chat->customerInfo($session),
            'history'  => $this->chat->historyFor($session->user_id, $session->id),
        ]);
    }

    public function poll(Request $request, ChatSession $session)
    {
        $data = $request->validate([
            'after' => ['nullable', 'string', 'size:26'],
            'v'     => ['nullable', 'string', 'max:64'],
        ]);

        if ($session->assigned_to && $session->assigned_to !== $request->user()->id && ! $request->user()->can('chat-manage')) {
            abort(403, 'Sesi chat ini sedang ditangani oleh staf lain.');
        }

        $messages = $this->chat->messagesAfter($session, $data['after'] ?? null);

        if ($messages->isEmpty() && ($data['v'] ?? null) === $this->chat->version($session)) {
            return response()->noContent();
        }

        $this->chat->markReadByAdmin($session);

        return response()->json([
            'session'  => $this->chat->presentSession($session->refresh(), $request->user()),
            'messages' => $messages,
        ]);
    }

    public function products(Request $request)
    {
        return response()->json([
            'products' => $this->chat->searchProducts($request->string('q')->trim()),
        ]);
    }

    public function send(SendChatMessageRequest $request, ChatSession $session)
    {
        $message = $this->chat->sendFromAdmin(
            $session,
            $request->user(),
            $request->validated('body'),
            $request->validated('ref'),
        );

        if (! $message) {
            return response()->json(['message' => 'Sesi sudah ditutup, pesan tidak terkirim.'], 422);
        }

        return response()->json([
            'message' => $this->chat->presentMessage($message),
            'session' => $this->chat->presentSession($session->refresh(), $request->user()),
        ], 201);
    }

    public function claim(Request $request, ChatSession $session)
    {
        if (! $this->chat->claim($session, $request->user())) {
            return response()->json(['message' => 'Sesi chat tidak dapat diambil.'], 422);
        }

        return response()->json([
            'session' => $this->chat->presentSession($session->refresh(), $request->user()),
        ]);
    }

    public function release(Request $request, ChatSession $session)
    {
        if (! $this->chat->release($session, $request->user())) {
            return response()->json(['message' => 'Sesi chat tidak dapat dilepas.'], 422);
        }

        return response()->json([
            'session' => $this->chat->presentSession($session->refresh(), $request->user()),
        ]);
    }

    public function assign(Request $request, ChatSession $session)
    {
        abort_unless($request->user()->can('chat-manage'), 403);

        $data = $request->validate([
            'staff_id' => ['required', 'exists:users,id'],
        ]);

        $targetStaff = User::findOrFail($data['staff_id']);

        if (! $this->chat->assign($session, $targetStaff, $request->user())) {
            return response()->json(['message' => 'Sesi chat tidak dapat dialihkan.'], 422);
        }

        return response()->json([
            'session' => $this->chat->presentSession($session->refresh(), $request->user()),
        ]);
    }

    public function staff(Request $request)
    {
        abort_unless($request->user()->can('chat-manage'), 403);

        return response()->json([
            'staff' => $this->chat->eligibleStaff(),
        ]);
    }

    public function spam(Request $request, ChatSession $session)
    {
        if (! $this->chat->markSpam($session, $request->user())) {
            return response()->json(['message' => 'Hanya sesi tamu yang masih terbuka yang bisa ditandai spam.'], 422);
        }

        return response()->noContent();
    }

    public function close(CloseChatSessionRequest $request, ChatSession $session)
    {
        $reason = $request->validated('reason') ?? ChatSession::CLOSE_RESOLVED;
        $block = (bool) $request->validated('block', false);

        if ($block && ! $request->user()->can('chat-block')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk memblokir pengguna dari chat.'], 403);
        }

        if (! $this->chat->close($session, $request->user(), $reason, $block)) {
            return response()->json(['message' => 'Sesi ini sudah ditutup.'], 422);
        }

        return response()->json(['session' => $this->chat->presentSession($session->refresh(), $request->user())]);
    }

    public function bulk(BulkChatActionRequest $request)
    {
        $done = $this->chat->bulk($request->validated('action'), $request->validated('ids'), $request->user());

        return response()->json(['done' => $done, 'skipped' => count($request->validated('ids')) - $done]);
    }

    public function awaiting(Request $request)
    {
        return response()->json([
            'awaiting' => $this->chat->awaitingCount(),
            'counts'   => $this->chat->awaitingCounts($request->user()),
        ]);
    }
}
