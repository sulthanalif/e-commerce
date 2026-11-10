<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendChatMessageRequest;
use App\Models\ChatSession;
use App\Models\StoreSetting;
use App\Services\ChatService;
use Illuminate\Http\Request;

/** Chat dari sisi pelanggan. Semua query dibatasi ke sesi milik user yang login. */
class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    /** Dipanggil saat drawer dibuka: sesi aktif, isi pesannya, dan daftar sesi lama. */
    public function state(Request $request)
    {
        $session = $this->chat->currentSessionFor($request->user());
        if ($session) {
            $this->chat->markReadByUser($session);
        }

        return response()->json([
            'session'  => $session ? $this->chat->presentSession($session) : null,
            'messages' => $session ? $this->chat->messagesAfter($session, null) : [],
            'history'  => $this->chat->historyFor($request->user()->id, $session?->id),
        ]);
    }

    public function poll(Request $request)
    {
        $data = $request->validate([
            'session' => ['required', 'string', 'size:26'],
            'after'   => ['nullable', 'string', 'size:26'],
            'v'       => ['nullable', 'string', 'max:64'],
        ]);

        $session = ChatSession::where('user_id', $request->user()->id)->findOrFail($data['session']);
        $messages = $this->chat->messagesAfter($session, $data['after'] ?? null);

        if ($messages->isEmpty() && ($data['v'] ?? null) === $this->chat->version($session)) {
            return response()->noContent();
        }

        $this->chat->markReadByUser($session);

        return response()->json([
            'session'  => $this->chat->presentSession($session),
            'messages' => $messages,
        ]);
    }

    public function send(SendChatMessageRequest $request)
    {
        // 422 supaya drawer yang masih terbuka menampilkan pesan ini, bukan "periksa koneksi".
        abort_unless(
            filter_var(StoreSetting::get('chat_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
            422,
            'Live chat sedang tidak tersedia. Silakan hubungi kami lewat WhatsApp.',
        );

        $message = $this->chat->sendFromCustomer($request->user(), $request->validated('body'), $request->validated('ref'));

        return response()->json([
            'message' => $this->chat->presentMessage($message),
            'session' => $this->chat->presentSession($message->session),
        ], 201);
    }

    /** Isi sesi yang sudah ditutup, read-only. */
    public function history(Request $request, string $session)
    {
        $session = ChatSession::where('user_id', $request->user()->id)->findOrFail($session);

        return response()->json(['messages' => $this->chat->messagesAfter($session, null)]);
    }

    public function unread(Request $request)
    {
        return response()->json(['unread' => $this->chat->unreadForUser($request->user())]);
    }
}
