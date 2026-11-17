<?php

namespace App\Console\Commands;

use App\Models\ChatSession;
use App\Models\StoreSetting;
use Illuminate\Console\Command;

/**
 * Tutup sesi yang pelanggannya diam setelah dibalas staf. Sesi yang masih menunggu balasan
 * staf (awaiting_reply) tidak disentuh: yang lambat staf, bukan pelanggan.
 */
class CloseIdleChats extends Command
{
    protected $signature = 'chat:close-idle';

    protected $description = 'Tutup otomatis sesi chat yang pelanggannya tidak membalas melewati batas waktu setelan.';

    public function handle(): void
    {
        $hours = (int) StoreSetting::get('chat_idle_close_hours', 24);
        if ($hours <= 0) {
            return;
        }

        $closed = ChatSession::where('status', ChatSession::STATUS_OPEN)
            ->where('awaiting_reply', false)
            ->where('last_message_at', '<', now()->subHours($hours))
            ->update([
                'status'       => ChatSession::STATUS_CLOSED,
                'close_reason' => ChatSession::CLOSE_UNRESPONSIVE,
                'closed_by'    => null,
                'closed_at'    => now(),
                'admin_unread' => 0,
                'user_unread'  => 0,
                'updated_at'   => now(),
            ]);

        $this->info("{$closed} sesi chat ditutup otomatis.");
    }
}
