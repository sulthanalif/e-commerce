<?php

namespace App\Events;

use App\Models\ChatSession;
use App\Models\StoreSetting;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $message;
    public string $sessionId;
    public string $customerName;
    public bool $isAdmin;
    public int $adminUnread;
    public bool $awaitingReply;
    public ?string $assignedTo;
    public ?string $assignedName;

    public function __construct(ChatSession $session, array $presentedMessage)
    {
        $this->sessionId = $session->id;
        $this->customerName = $session->customer_name;
        $this->isAdmin = (bool) ($presentedMessage['is_admin'] ?? false);
        $this->message = $presentedMessage;
        $this->adminUnread = (int) $session->admin_unread;
        $this->awaitingReply = (bool) $session->awaiting_reply;
        $this->assignedTo = $session->assigned_to;
        $this->assignedName = $session->assignedStaff?->name;

        $this->applyDynamicPusherConfig();
    }

    private function applyDynamicPusherConfig(): void
    {
        $enabled = filter_var(StoreSetting::get('pusher_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $key = StoreSetting::get('pusher_app_key', env('PUSHER_APP_KEY'));
        $secret = StoreSetting::get('pusher_app_secret', env('PUSHER_APP_SECRET'));
        $appId = StoreSetting::get('pusher_app_id', env('PUSHER_APP_ID'));
        $cluster = StoreSetting::get('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap1'));

        if ($enabled && $key && $secret && $appId) {
            config([
                'broadcasting.default' => 'pusher',
                'broadcasting.connections.pusher.key' => $key,
                'broadcasting.connections.pusher.secret' => $secret,
                'broadcasting.connections.pusher.app_id' => $appId,
                'broadcasting.connections.pusher.options.cluster' => $cluster,
            ]);
        } else {
            config(['broadcasting.default' => 'null']);
        }
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("chat.session.{$this->sessionId}"),
            new PrivateChannel('chat.inbox'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }
}
