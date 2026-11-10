<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendChatMessageRequest;
use App\Models\ChatSession;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Inbox chat untuk admin & sales (permission chat-page). */
class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index()
    {
        return Inertia::render('chat/Index');
    }

    public function inbox(Request $request)
    {
        $data = $request->validate([
            'status'   => ['nullable', 'in:open,closed'],
            'awaiting' => ['nullable', 'boolean'],
            'q'        => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json([
            'sessions' => $this->chat->inbox($data['status'] ?? 'open', (bool) ($data['awaiting'] ?? false), $data['q'] ?? null),
            'awaiting' => $this->chat->awaitingCount(),
        ]);
    }

    public function show(ChatSession $session)
    {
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

    public function send(SendChatMessageRequest $request, ChatSession $session)
    {
        $message = $this->chat->sendFromAdmin($session, $request->user(), $request->validated('body'));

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

    public function close(Request $request, ChatSession $session)
    {
        if (! $this->chat->close($session, $request->user())) {
            return response()->json(['message' => 'Sesi ini sudah ditutup.'], 422);
        }

        return response()->json(['session' => $this->chat->presentSession($session->refresh())]);
    }

    public function awaiting()
    {
        return response()->json(['awaiting' => $this->chat->awaitingCount()]);
    }
}
