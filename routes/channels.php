<?php

use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('chat.session.{sessionId}', function ($user, string $sessionId) {
    if (!$user) {
        return false;
    }

    // Staf dengan akses chat selalu boleh mendengarkan pesan masuk
    if ($user instanceof User && ($user->can('chat-page') || $user->hasRole(['superadmin', 'admin', 'sales']))) {
        return true;
    }

    // Pelanggan hanya boleh mendengarkan sesinya sendiri
    $session = ChatSession::find($sessionId);
    if ($session && $session->user_id === $user->id) {
        return true;
    }

    return false;
});

Broadcast::channel('chat.inbox', function ($user) {
    if (!$user) {
        return false;
    }
    return $user instanceof User && ($user->can('chat-page') || $user->hasRole(['superadmin', 'admin', 'sales']));
});
