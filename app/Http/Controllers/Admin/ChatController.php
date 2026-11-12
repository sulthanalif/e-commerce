<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkChatActionRequest;
use App\Http\Requests\CloseChatSessionRequest;
use App\Http\Requests\SendChatMessageRequest;
use App\Models\ChatSession;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Inbox chat untuk admin & sales (permission chat-page).
 * Supervisi (tab Spam/Terhapus, hapus, pulihkan) butuh chat-manage / chat-delete / chat-restore.
 */
class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index()
    {
        return Inertia::render('chat/Index', [
            'pusher' => [
                'enabled' => filter_var(\App\Models\StoreSetting::get('pusher_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'key'     => \App\Models\StoreSetting::get('pusher_app_key', env('PUSHER_APP_KEY', '')),
                'cluster' => \App\Models\StoreSetting::get('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap1')),
            ],
            'vapidPublicKey' => \App\Models\StoreSetting::get('webpush_vapid_public_key', env('VAPID_PUBLIC_KEY', '')),
        ]);
    }

    public function inbox(Request $request)
    {
        $data = $request->validate([
            'status'   => ['nullable', 'in:open,closed,spam,trashed'],
            'awaiting' => ['nullable', 'boolean'],
            'q'        => ['nullable', 'string', 'max:100'],
        ]);

        if (in_array($data['status'] ?? 'open', ['spam', 'trashed'], true)) {
            abort_unless($request->user()->can('chat-manage'), 403);
        }

        return response()->json([
            'sessions' => $this->chat->inbox($data['status'] ?? 'open', (bool) ($data['awaiting'] ?? false), $data['q'] ?? null),
            'awaiting' => $this->chat->awaitingCount(),
        ]);
    }

    public function show(Request $request, ChatSession $session)
    {
        // Sesi spam dan terhapus hanya untuk atasan. 404, bukan 403: staf lain tidak perlu tahu sesinya ada.
        if ($session->trashed() || $session->status === ChatSession::STATUS_SPAM) {
            abort_unless($request->user()->can('chat-manage'), 404);
        }

        $this->chat->markReadByAdmin($session);

        return response()->json([
            'session'  => $this->chat->presentSession($session->refresh()),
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

        $messages = $this->chat->messagesAfter($session, $data['after'] ?? null);

        if ($messages->isEmpty() && ($data['v'] ?? null) === $this->chat->version($session)) {
            return response()->noContent();
        }

        $this->chat->markReadByAdmin($session);

        return response()->json([
            'session'  => $this->chat->presentSession($session->refresh()),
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
            'session' => $this->chat->presentSession($session->refresh()),
        ], 201);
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

        if (! $this->chat->close($session, $request->user(), $reason, $block)) {
            return response()->json(['message' => 'Sesi ini sudah ditutup.'], 422);
        }

        return response()->json(['session' => $this->chat->presentSession($session->refresh())]);
    }

    public function bulk(BulkChatActionRequest $request)
    {
        $done = $this->chat->bulk($request->validated('action'), $request->validated('ids'), $request->user());

        return response()->json(['done' => $done, 'skipped' => count($request->validated('ids')) - $done]);
    }

    public function awaiting()
    {
        return response()->json(['awaiting' => $this->chat->awaitingCount()]);
    }
}
