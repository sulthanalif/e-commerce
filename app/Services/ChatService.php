<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Chat pelanggan ↔ admin berbasis polling.
 *
 * Satu pelanggan punya paling banyak satu sesi terbuka. Pesan pelanggan setelah sesi
 * ditutup membuka sesi baru. Tidak ada operasi hapus: riwayat chat sengaja permanen.
 */
class ChatService
{
    public function openSessionFor(User $user): ?ChatSession
    {
        return ChatSession::where('user_id', $user->id)->where('status', ChatSession::STATUS_OPEN)->first();
    }

    /** Sesi terbuka, atau sesi terakhir yang sudah ditutup supaya pelanggan masih melihat penutupnya. */
    public function currentSessionFor(User $user): ?ChatSession
    {
        return $this->openSessionFor($user)
            ?? ChatSession::where('user_id', $user->id)->latest('id')->first();
    }

    public function unreadForUser(User $user): int
    {
        return (int) ChatSession::where('user_id', $user->id)
            ->where('status', ChatSession::STATUS_OPEN)
            ->value('user_unread');
    }

    /** Jumlah sesi terbuka yang pesan terakhirnya dari pelanggan (belum dibalas). */
    public function awaitingCount(): int
    {
        return ChatSession::where('status', ChatSession::STATUS_OPEN)->where('awaiting_reply', true)->count();
    }

    /**
     * Pesan pelanggan. Sesi terbuka dibuat di sini kalau belum ada.
     *
     * @param  array{type: string, id: string}|null  $ref
     */
    public function sendFromCustomer(User $user, string $body, ?array $ref = null): ChatMessage
    {
        return DB::transaction(function () use ($user, $body, $ref) {
            // Kunci baris user supaya dua pesan yang datang bersamaan tidak membuat dua sesi terbuka.
            User::whereKey($user->id)->lockForUpdate()->first();

            $session = ChatSession::where('user_id', $user->id)
                ->where('status', ChatSession::STATUS_OPEN)
                ->lockForUpdate()
                ->first()
                ?? ChatSession::create([
                    'user_id'       => $user->id,
                    'customer_name' => $user->name,
                    'status'        => ChatSession::STATUS_OPEN,
                ]);

            $message = $this->appendMessage($session, $user, false, $body, $this->resolveRef($user, $ref));

            $session->forceFill([
                'last_message_at' => $message->created_at,
                'awaiting_reply'  => true,
                'admin_unread'    => $session->admin_unread + 1,
            ])->save();

            return $message;
        });
    }

    public function sendFromAdmin(ChatSession $session, User $admin, string $body): ?ChatMessage
    {
        return DB::transaction(function () use ($session, $admin, $body) {
            $session = ChatSession::whereKey($session->id)->lockForUpdate()->first();
            if (! $session->isOpen()) {
                return null;
            }

            $message = $this->appendMessage($session, $admin, true, $body);

            // Admin membalas berarti semua pesan pelanggan sebelumnya sudah dibaca.
            $session->forceFill([
                'last_message_at'    => $message->created_at,
                'awaiting_reply'     => false,
                'user_unread'        => $session->user_unread + 1,
                'admin_unread'       => 0,
                'admin_last_read_id' => $message->id,
            ])->save();

            return $message;
        });
    }

    public function close(ChatSession $session, User $admin): bool
    {
        if (! $session->isOpen()) {
            return false;
        }

        $session->forceFill([
            'status'         => ChatSession::STATUS_CLOSED,
            'closed_by'      => $admin->id,
            'closed_at'      => now(),
            'awaiting_reply' => false,
            'admin_unread'   => 0,
            'user_unread'    => 0,
        ])->save();

        ActivityLog::record('chat', 'close', "Menutup sesi chat {$session->customer_name}", ChatSession::class, $session->id);

        return true;
    }

    public function markReadByUser(ChatSession $session): void
    {
        if ($session->user_unread > 0) {
            $session->forceFill(['user_unread' => 0])->save();
        }
    }

    public function markReadByAdmin(ChatSession $session): void
    {
        $lastId = $session->messages()->where('is_admin', false)->max('id');
        if ($session->admin_unread > 0 || $lastId !== $session->admin_last_read_id) {
            $session->forceFill(['admin_unread' => 0, 'admin_last_read_id' => $lastId])->save();
        }
    }

    /** Pesan setelah cursor. Cursor kosong berarti seluruh isi sesi. */
    public function messagesAfter(ChatSession $session, ?string $after): Collection
    {
        return $session->messages()
            ->when($after, fn ($q) => $q->where('id', '>', $after))
            ->get()
            ->map(fn (ChatMessage $m) => $this->presentMessage($m));
    }

    /**
     * Penanda perubahan di luar pesan baru (status sesi, tanda dibaca). Kalau sama dengan
     * yang dikirim klien dan tidak ada pesan baru, poll dijawab 204 tanpa body.
     */
    public function version(ChatSession $session): string
    {
        return $session->status . ':' . ($session->admin_last_read_id ?? '-');
    }

    public function presentSession(ChatSession $session): array
    {
        $session->loadMissing('closer:id,name');

        return [
            'id'                 => $session->id,
            'status'             => $session->status,
            'customer_name'      => $session->customer_name,
            'admin_last_read_id' => $session->admin_last_read_id,
            'created_at'         => $session->created_at?->toIso8601String(),
            'closed_at'          => $session->closed_at?->toIso8601String(),
            'closed_by_name'     => $session->closer?->name,
            'version'            => $this->version($session),
        ];
    }

    public function presentMessage(ChatMessage $m): array
    {
        return [
            'id'          => $m->id,
            'body'        => $m->body,
            'is_admin'    => $m->is_admin,
            'sender_name' => $m->sender_name,
            'ref'         => $m->ref,
            'created_at'  => $m->created_at?->toIso8601String(),
        ];
    }

    /** Sesi yang sudah ditutup milik user, terbaru dulu. Isinya dimuat terpisah saat dibuka. */
    public function historyFor(?string $userId, ?string $exceptId = null): Collection
    {
        if (! $userId) {
            return collect();
        }

        return ChatSession::with('closer:id,name')
            ->withCount('messages')
            ->where('user_id', $userId)
            ->where('status', ChatSession::STATUS_CLOSED)
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (ChatSession $s) => [
                'id'             => $s->id,
                'created_at'     => $s->created_at?->toIso8601String(),
                'closed_at'      => $s->closed_at?->toIso8601String(),
                'closed_by_name' => $s->closer?->name,
                'messages_count' => $s->messages_count,
            ]);
    }

    /**
     * Daftar sesi untuk inbox admin.
     * ponytail: inbox selalu mengembalikan halaman pertama penuh tanpa 204, karena yang membuka
     * hanya segelintir staf. Tambah penanda versi kalau jumlah staf yang online puluhan.
     */
    public function inbox(string $status, bool $awaitingOnly, ?string $search)
    {
        return ChatSession::with('latestMessage')
            ->where('status', $status === ChatSession::STATUS_CLOSED ? ChatSession::STATUS_CLOSED : ChatSession::STATUS_OPEN)
            ->when($awaitingOnly, fn ($q) => $q->where('awaiting_reply', true))
            ->when($search, fn ($q) => $q->where('customer_name', 'like', '%' . $search . '%'))
            ->orderByDesc('last_message_at')
            ->simplePaginate(30)
            ->through(fn (ChatSession $s) => [
                'id'              => $s->id,
                'customer_name'   => $s->customer_name,
                'status'          => $s->status,
                'awaiting_reply'  => $s->awaiting_reply,
                'admin_unread'    => $s->admin_unread,
                'last_message_at' => $s->last_message_at?->toIso8601String(),
                'last_message'    => $s->latestMessage ? [
                    'body'     => Str::limit($s->latestMessage->body, 80),
                    'is_admin' => $s->latestMessage->is_admin,
                ] : null,
            ]);
    }

    /** Info singkat pelanggan di samping thread admin. */
    public function customerInfo(ChatSession $session): ?array
    {
        $user = $session->user;
        if (! $user) {
            return null;
        }

        return [
            'name'   => $user->name,
            'email'  => $user->email,
            'since'  => $user->created_at?->toIso8601String(),
            'orders' => Order::where('user_id', $user->id)->latest()->limit(3)
                ->get(['id', 'order_number', 'status', 'grand_total', 'created_at'])
                ->map(fn (Order $o) => [
                    'id'           => $o->id,
                    'order_number' => $o->order_number,
                    'status_label' => $o->status_label,
                    'grand_total'  => (float) $o->grand_total,
                    'created_at'   => $o->created_at?->toIso8601String(),
                ]),
        ];
    }

    private function appendMessage(ChatSession $session, User $sender, bool $isAdmin, string $body, ?array $ref = null): ChatMessage
    {
        // Poll membaca "id > cursor", jadi ID wajib naik sesuai urutan simpan. ULID dari dua proses
        // pada milidetik yang sama bisa terbalik; sesi sudah dikunci, jadi cukup bandingkan dengan
        // pesan terakhir dan ulangi sampai lebih besar.
        $lastId = ChatMessage::where('chat_session_id', $session->id)->max('id');
        $id = strtolower((string) Str::ulid());
        while ($lastId && strcmp($id, $lastId) <= 0) {
            usleep(1000);
            $id = strtolower((string) Str::ulid());
        }

        $message = new ChatMessage([
            'chat_session_id' => $session->id,
            'sender_id'       => $sender->id,
            'sender_name'     => $sender->name,
            'is_admin'        => $isAdmin,
            'body'            => trim($body),
            'ref'             => $ref,
        ]);
        $message->id = $id;
        $message->save();

        return $message;
    }

    /** Ubah {type, id} dari klien jadi kartu siap tampil. Ref yang tidak valid dibuang diam-diam. */
    private function resolveRef(User $user, ?array $ref): ?array
    {
        if (! $ref) {
            return null;
        }

        if ($ref['type'] === 'product') {
            $product = Product::with('primaryImage')->where('is_active', true)->find($ref['id']);

            return $product ? [
                'type'  => 'product',
                'title' => $product->name,
                'url'   => '/product/' . $product->id,
                'image' => $product->primaryImage?->image_path ? Storage::url($product->primaryImage->image_path) : null,
            ] : null;
        }

        $order = Order::where('user_id', $user->id)->where('order_number', $ref['id'])->first();

        return $order ? [
            'type'     => 'order',
            'title'    => 'Pesanan #' . $order->order_number,
            'subtitle' => $order->status_label,
            'url'      => '/order/' . $order->order_number,
        ] : null;
    }
}
