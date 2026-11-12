<?php

namespace App\Notifications;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class ChatMessageWebPushNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ChatSession $session,
        public ChatMessage $message
    ) {}

    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        $title = $this->message->is_admin
            ? 'Pesan Baru dari CS Jaya PC'
            : "Pesan Baru dari {$this->session->customer_name}";

        $snippet = trim((string) preg_replace('/\s+/', ' ', (string) $this->message->body));
        $preview = mb_strlen($snippet) > 80 ? mb_substr($snippet, 0, 80) . '…' : $snippet;
        $url = $this->message->is_admin ? '/shop' : "/admin/chat?session={$this->session->id}";

        return (new WebPushMessage)
            ->title($title)
            ->icon('/images/logo.png')
            ->badge('/favicon.ico')
            ->body($preview ?: 'Mengirim pesan baru.')
            ->tag("chat-{$this->session->id}")
            ->data(['url' => $url]);
    }
}
