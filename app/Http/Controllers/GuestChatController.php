<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuestChatPollRequest;
use App\Http\Requests\SendGuestChatMessageRequest;
use App\Http\Requests\StartGuestChatRequest;
use App\Services\ChatService;
use Illuminate\Http\Request;

/** Chat tamu tanpa login. Semua akses lewat cookie tamu, ID sesi dari klien tidak pernah dipercaya. */
class GuestChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function state(Request $request)
    {
        $session = $this->chat->guestSession($this->chat->guestTokenFrom($request));
        if ($session) {
            $this->chat->markReadByUser($session);
        }

        return response()->json([
            'session'  => $session ? $this->chat->presentSession($session) : null,
            'messages' => $session ? $this->chat->messagesAfter($session, null) : [],
            'history'  => [],
        ]);
    }

    public function poll(GuestChatPollRequest $request)
    {
        $session = $this->chat->guestSession($this->chat->guestTokenFrom($request));
        if (! $session) {
            return response()->noContent();
        }

        $messages = $this->chat->messagesAfter($session, $request->validated('after'));
        if ($messages->isEmpty() && $request->validated('v') === $this->chat->version($session)) {
            return response()->noContent();
        }

        $this->chat->markReadByUser($session);

        return response()->json([
            'session'  => $this->chat->presentSession($session),
            'messages' => $messages,
        ]);
    }

    public function start(StartGuestChatRequest $request)
    {
        $this->abortUnlessAvailable();

        [$message, $token] = $this->chat->startGuest(
            $request->validated('name'),
            $request->validated('body'),
            $request->validated('ref'),
            $this->chat->guestTokenFrom($request),
            $request->ip(),
        );

        return response()->json([
            'message' => $this->chat->presentMessage($message),
            'session' => $this->chat->presentSession($message->session),
        ], 201)->withCookie(cookie(
            ChatService::GUEST_COOKIE, $token, 60 * 24 * max(1, (int) \App\Models\StoreSetting::get('chat_guest_cookie_days', 30)), '/', null, $request->secure(), true, false, 'lax',
        ));
    }

    public function send(SendGuestChatMessageRequest $request)
    {
        $this->abortUnlessAvailable();

        $message = $this->chat->sendFromGuest(
            $this->chat->guestTokenFrom($request),
            $request->validated('body'),
            $request->validated('ref'),
            $request->ip(),
        );

        return response()->json([
            'message' => $this->chat->presentMessage($message),
            'session' => $this->chat->presentSession($message->session),
        ], 201);
    }

    public function unread(Request $request)
    {
        return response()->json(['unread' => $this->chat->unreadForGuest($this->chat->guestTokenFrom($request))]);
    }

    private function abortUnlessAvailable(): void
    {
        // 422 supaya drawer yang masih terbuka menampilkan pesan ini, bukan "periksa koneksi".
        abort_unless($this->chat->guestChatAvailable(), 422, 'Chat tamu sedang tidak tersedia. Silakan hubungi kami lewat WhatsApp.');
    }
}
