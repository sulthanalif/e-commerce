<?php

namespace App\Events;

use App\Models\ChatSession;
use App\Models\StoreSetting;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Broadcast;

class ChatMessageSent implements ShouldBroadcastNow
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
    }

    /**
     * Terapkan kredensial Pusher dari store_settings (fallback .env) ke config runtime
     * dan reset driver cache agar BroadcastManager memakai kredensial terbaru.
     */
    public static function applyPusherConfig(): bool
    {
        $raw = StoreSetting::whereIn('key', [
            'pusher_enabled',
            'pusher_app_id',
            'pusher_app_key',
            'pusher_app_secret',
            'pusher_app_cluster',
        ])->pluck('value', 'key');

        $enabled = filter_var($raw['pusher_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $key = ($raw['pusher_app_key'] ?? '') !== '' ? $raw['pusher_app_key'] : env('PUSHER_APP_KEY');
        $secret = ($raw['pusher_app_secret'] ?? '') !== '' ? $raw['pusher_app_secret'] : env('PUSHER_APP_SECRET');
        $appId = ($raw['pusher_app_id'] ?? '') !== '' ? $raw['pusher_app_id'] : env('PUSHER_APP_ID');
        $cluster = ($raw['pusher_app_cluster'] ?? '') !== '' ? $raw['pusher_app_cluster'] : env('PUSHER_APP_CLUSTER', 'ap1');

        if ($enabled && $key && $secret && $appId) {
            config([
                'broadcasting.default' => 'pusher',
                'broadcasting.connections.pusher.key' => $key,
                'broadcasting.connections.pusher.secret' => $secret,
                'broadcasting.connections.pusher.app_id' => $appId,
                'broadcasting.connections.pusher.options.cluster' => $cluster,
                'broadcasting.connections.pusher.options.useTLS' => true,
                'broadcasting.connections.pusher.client_options.connect_timeout' => 5,
                'broadcasting.connections.pusher.client_options.timeout' => 5,
            ]);
            Broadcast::purge('pusher');

            return true;
        }

        config(['broadcasting.default' => 'null']);
        Broadcast::purge('null');

        return false;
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
