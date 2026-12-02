<?php

namespace App\Services;

use App\Events\ChatMessageSent;
use App\Models\ActivityLog;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Notifications\ChatMessageWebPushNotification;
use App\Support\SearchTerms;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Chat pelanggan ↔ admin berbasis polling.
 *
 * Satu pelanggan punya paling banyak satu sesi terbuka. Pesan pelanggan setelah sesi
 * ditutup membuka sesi baru. Sesi ditutup/spam bisa dihapus atasan (soft delete, chat-delete)
 * dan dipulihkan lagi (chat-restore). Tidak ada hapus permanen.
 */
class ChatService
{
    public const GUEST_COOKIE = 'jp_guest_chat';

    /** Rem darurat kalau botnet lolos batas per IP: inbox staf tidak boleh banjir. */
    private const GUEST_SESSIONS_PER_HOUR = 30;

    private const GUEST_MAX_UNREAD = 10;
    private const GUEST_BLOCK_HOURS = 24;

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

    /** Rincian jumlah antrean & chat aktif menunggu balasan. */
    public function awaitingCounts(?User $user = null): array
    {
        $openAwaiting = ChatSession::where('status', ChatSession::STATUS_OPEN)->where('awaiting_reply', true);

        return [
            'total'      => (clone $openAwaiting)->count(),
            'unassigned' => (clone $openAwaiting)->whereNull('assigned_to')->count(),
            'mine'       => $user ? (clone $openAwaiting)->where('assigned_to', $user->id)->count() : 0,
        ];
    }

    /** Staf yang berhak menangani chat (admin, sales, superadmin). */
    public function eligibleStaff(): Collection
    {
        return User::role(['superadmin', 'admin', 'sales'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /**
     * Pesan pelanggan. Sesi terbuka dibuat di sini kalau belum ada.
     *
     * @param  array{type: string, id: string}|null  $ref
     */
    public function sendFromCustomer(User $user, string $body, ?array $ref = null): ChatMessage
    {
        if (Cache::has('chat:user:block:' . $user->id)) {
            abort(422, 'Fitur chat untuk akun Anda sedang dibatasi sementara karena indikasi spam atau penyalahgunaan. Silakan hubungi kami lewat WhatsApp.');
        }

        $message = DB::transaction(function () use ($user, $body, $ref) {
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

            $message = $this->appendMessage($session, $user, $user->name, false, $body, $this->resolveRef($user, $ref));

            $session->forceFill([
                'last_message_at' => $message->created_at,
                'awaiting_reply'  => true,
                'admin_unread'    => $session->admin_unread + 1,
            ])->save();

            return $message;
        });

        $this->dispatchRealtimeAndPush($message);

        return $message;
    }

    /** Produksi wajib Turnstile: tanpa key, chat tamu tidak dibuka sama sekali. */
    public function guestChatAvailable(): bool
    {
        $settings = StoreSetting::whereIn('key', ['chat_enabled', 'chat_guest_enabled'])->pluck('value', 'key');
        $on = fn (string $key) => filter_var($settings[$key] ?? '1', FILTER_VALIDATE_BOOLEAN);

        return $on('chat_enabled')
            && $on('chat_guest_enabled')
            && (app(TurnstileService::class)->enabled() || ! app()->isProduction());
    }

    public function guestTokenFrom(Request $request): ?string
    {
        $token = $request->cookie(self::GUEST_COOKIE);

        return is_string($token) && $token !== '' ? $token : null;
    }

    /** Sesi terbuka tamu, atau sesi terakhir yang sudah ditutup. Sesi spam tidak pernah dikembalikan. */
    public function guestSession(?string $token): ?ChatSession
    {
        if (! $token) {
            return null;
        }

        return ChatSession::where('guest_token_hash', $this->guestHash($token))
            ->whereIn('status', [ChatSession::STATUS_OPEN, ChatSession::STATUS_CLOSED])
            ->latest('id')
            ->first();
    }

    public function unreadForGuest(?string $token): int
    {
        $session = $this->guestSession($token);

        return $session?->isOpen() ? (int) $session->user_unread : 0;
    }

    /**
     * Pesan pertama tamu, satu-satunya jalan membuat sesi tamu. Pemanggil sudah lolos cek bot.
     *
     * @param  array{type: string, id: string}|null  $ref
     * @return array{0: ChatMessage, 1: string} pesan dan token untuk cookie
     */
    public function startGuest(string $name, string $body, ?array $ref, ?string $token, string $ip): array
    {
        $this->rejectBlockedGuest($token, $ip);

        // Dua tab: tab kedua belum tahu sesinya sudah ada, jadi cukup lanjutkan sesi itu.
        if ($token && $this->guestSession($token)?->isOpen()) {
            return [$this->sendFromGuest($token, $body, $ref, $ip), $token];
        }

        // ponytail: batas global tanpa kunci, bisa lewat sedikit saat banyak request bersamaan.
        $recent = ChatSession::whereNotNull('guest_token_hash')->where('created_at', '>=', now()->subHour())->count();
        if ($recent >= self::GUEST_SESSIONS_PER_HOUR) {
            $this->failGuest('Chat tamu sedang penuh. Silakan hubungi kami lewat WhatsApp.');
        }

        $token ??= Str::random(40);

        $message = DB::transaction(function () use ($name, $body, $ref, $token, $ip) {
            $session = ChatSession::create([
                'guest_token_hash' => $this->guestHash($token),
                'guest_ip'         => $ip,
                'customer_name'    => $name,
                'status'           => ChatSession::STATUS_OPEN,
            ]);

            $message = $this->appendMessage($session, null, $name, false, $body, $this->resolveRef(null, $ref));

            $session->forceFill([
                'last_message_at' => $message->created_at,
                'awaiting_reply'  => true,
                'admin_unread'    => 1,
            ])->save();

            return $message;
        });

        $this->dispatchRealtimeAndPush($message);

        return [$message, $token];
    }

    /** @param  array{type: string, id: string}|null  $ref */
    public function sendFromGuest(?string $token, string $body, ?array $ref, string $ip): ChatMessage
    {
        $this->rejectBlockedGuest($token, $ip);

        $message = DB::transaction(function () use ($token, $body, $ref) {
            $session = $token
                ? ChatSession::where('guest_token_hash', $this->guestHash($token))
                    ->where('status', ChatSession::STATUS_OPEN)
                    ->lockForUpdate()
                    ->first()
                : null;

            if (! $session) {
                $this->failGuest('Sesi chat ini sudah selesai. Tutup lalu buka lagi chat untuk memulai sesi baru.');
            }

            if ($session->admin_unread >= self::GUEST_MAX_UNREAD) {
                $this->failGuest('Pesanmu sudah kami terima. Tunggu balasan admin sebelum mengirim lagi.');
            }

            $message = $this->appendMessage($session, null, $session->customer_name, false, $body, $this->resolveRef(null, $ref));

            $session->forceFill([
                'last_message_at' => $message->created_at,
                'awaiting_reply'  => true,
                'admin_unread'    => $session->admin_unread + 1,
            ])->save();

            return $message;
        });

        $this->dispatchRealtimeAndPush($message);

        return $message;
    }

    /** Sembunyikan sesi dari kedua tab inbox, lalu blokir cookie dan IP tamunya. */
    public function markSpam(ChatSession $session, User $admin): bool
    {
        if (! $session->guest_token_hash || ! $session->isOpen()) {
            return false;
        }

        $session->forceFill([
            'status'         => ChatSession::STATUS_SPAM,
            'close_reason'   => ChatSession::CLOSE_SPAM,
            'closed_by'      => $admin->id,
            'closed_at'      => now(),
            'awaiting_reply' => false,
            'admin_unread'   => 0,
            'user_unread'    => 0,
        ])->save();

        $until = now()->addHours(self::GUEST_BLOCK_HOURS);
        Cache::put('chat:guest:block:token:' . $session->guest_token_hash, true, $until);
        if ($session->guest_ip) {
            Cache::put('chat:guest:block:ip:' . $session->guest_ip, true, $until);
        }

        ActivityLog::record('chat', 'spam', "Menandai chat tamu {$session->customer_name} sebagai spam", ChatSession::class, $session->id);

        return true;
    }

    private function guestHash(string $token): string
    {
        return hash('sha256', $token);
    }

    private function rejectBlockedGuest(?string $token, string $ip): void
    {
        if (Cache::has('chat:guest:block:ip:' . $ip) || ($token && Cache::has('chat:guest:block:token:' . $this->guestHash($token)))) {
            $this->failGuest('Chat tamu tidak bisa dipakai dari perangkat ini. Silakan hubungi kami lewat WhatsApp.');
        }
    }

    private function failGuest(string $message): never
    {
        throw ValidationException::withMessages(['body' => $message]);
    }

    public function sendFromAdmin(ChatSession $session, User $admin, string $body, ?array $ref = null): ?ChatMessage
    {
        $message = DB::transaction(function () use ($session, $admin, $body, $ref) {
            $session = ChatSession::whereKey($session->id)->lockForUpdate()->first();
            if (! $session->isOpen()) {
                return null;
            }

            // Sistem potting: jika sesi belum diambil, otomatis diklaim oleh staf pengirim.
            // Jika sudah dipegang staf lain dan pengirim bukan supervisor, tolak agar tidak bercampur.
            if (! $session->assigned_to) {
                $session->assigned_to = $admin->id;
                $session->assigned_at = now();
            } elseif ($session->assigned_to !== $admin->id && ! $admin->can('chat-manage')) {
                $handlerName = $session->assignedStaff?->name ?? 'staf lain';
                throw ValidationException::withMessages([
                    'body' => "Sesi chat ini sedang ditangani oleh {$handlerName}.",
                ]);
            }

            $message = $this->appendMessage($session, $admin, $admin->name, true, $body, $this->resolveRef($admin, $ref));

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

        if ($message) {
            $this->dispatchRealtimeAndPush($message);
        }

        return $message;
    }

    /** Klaim sesi chat dari antrean ke staf saat ini. */
    public function claim(ChatSession $session, User $admin): bool
    {
        if (! $session->isOpen()) {
            return false;
        }

        // Jika sudah dipegang staf lain dan bukan supervisor, tolak
        if ($session->assigned_to && $session->assigned_to !== $admin->id && ! $admin->can('chat-manage')) {
            return false;
        }

        $session->forceFill([
            'assigned_to' => $admin->id,
            'assigned_at' => now(),
        ])->save();

        ActivityLog::record('chat', 'claim', "Mengambil sesi chat {$session->customer_name}", ChatSession::class, $session->id);

        return true;
    }

    /** Kembalikan sesi chat ke antrean publik (lepas penanganan). */
    public function release(ChatSession $session, User $admin): bool
    {
        if (! $session->isOpen()) {
            return false;
        }

        // Hanya staf penangan atau supervisor yang boleh melepas chat ke antrean
        if ($session->assigned_to !== $admin->id && ! $admin->can('chat-manage')) {
            return false;
        }

        $session->forceFill([
            'assigned_to' => null,
            'assigned_at' => null,
        ])->save();

        ActivityLog::record('chat', 'release', "Melepas sesi chat {$session->customer_name} kembali ke antrean", ChatSession::class, $session->id);

        return true;
    }

    /** Alihkan sesi chat ke staf tertentu (khusus supervisor / chat-manage). */
    public function assign(ChatSession $session, User $targetStaff, User $admin): bool
    {
        if (! $session->isOpen() || ! $admin->can('chat-manage')) {
            return false;
        }

        $session->forceFill([
            'assigned_to' => $targetStaff->id,
            'assigned_at' => now(),
        ])->save();

        ActivityLog::record('chat', 'assign', "Mengalihkan sesi chat {$session->customer_name} ke {$targetStaff->name}", ChatSession::class, $session->id);

        return true;
    }

    public function close(ChatSession $session, User $admin, string $reason = ChatSession::CLOSE_RESOLVED, bool $block = false): bool
    {
        if (! $session->isOpen()) {
            return false;
        }

        $isSpam = $reason === ChatSession::CLOSE_SPAM;
        $status = $isSpam ? ChatSession::STATUS_SPAM : ChatSession::STATUS_CLOSED;

        $session->forceFill([
            'status'         => $status,
            'close_reason'   => $reason,
            'closed_by'      => $admin->id,
            'closed_at'      => now(),
            'awaiting_reply' => false,
            'admin_unread'   => 0,
            'user_unread'    => 0,
        ])->save();

        if ($block || $isSpam) {
            $until = now()->addHours(self::GUEST_BLOCK_HOURS);
            if ($session->guest_token_hash) {
                Cache::put('chat:guest:block:token:' . $session->guest_token_hash, true, $until);
                if ($session->guest_ip) {
                    Cache::put('chat:guest:block:ip:' . $session->guest_ip, true, $until);
                }
            }
            if ($session->user_id) {
                Cache::put('chat:user:block:' . $session->user_id, true, $until);
            }
        }

        $reasonLabel = ChatSession::CLOSE_REASONS[$reason] ?? $reason;
        ActivityLog::record('chat', 'close', "Menutup sesi chat {$session->customer_name} ({$reasonLabel})", ChatSession::class, $session->id);

        return true;
    }

    /** Hanya sesi ditutup/spam: pelanggan yang sedang chat tidak boleh kehilangan percakapannya. */
    public function delete(ChatSession $session, User $admin): bool
    {
        if ($session->isOpen() || $session->trashed()) {
            return false;
        }

        $session->forceFill(['deleted_by' => $admin->id])->save();
        $session->delete();

        ActivityLog::record('chat', 'delete', "Menghapus sesi chat {$session->customer_name}", ChatSession::class, $session->id);

        return true;
    }

    /** Pulihkan dari tempat sampah dengan status sebelum dihapus (ditutup atau spam). */
    public function restore(ChatSession $session, User $admin): bool
    {
        if (! $session->trashed()) {
            return false;
        }

        $session->deleted_by = null;
        $session->restore(); // restore() ikut menyimpan deleted_by

        ActivityLog::record('chat', 'restore', "Memulihkan sesi chat {$session->customer_name}", ChatSession::class, $session->id);

        return true;
    }

    /** Hapus permanen sesi chat beserta semua pesannya dari database. */
    public function forceDelete(ChatSession $session, User $admin): bool
    {
        if (! $session->trashed()) {
            return false;
        }

        $customerName = $session->customer_name;
        $id = $session->id;

        DB::transaction(function () use ($session) {
            $session->messages()->delete();
            $session->forceDelete();
        });

        ActivityLog::record('chat', 'force-delete', "Menghapus permanen sesi chat {$customerName}", ChatSession::class, $id);

        return true;
    }

    /** Spam jadi sesi ditutup biasa, dan blokir 24 jam tamunya dicabut. */
    public function unmarkSpam(ChatSession $session, User $admin): bool
    {
        if ($session->status !== ChatSession::STATUS_SPAM || $session->trashed()) {
            return false;
        }

        $session->forceFill([
            'status'       => ChatSession::STATUS_CLOSED,
            'close_reason' => ChatSession::CLOSE_RESOLVED,
        ])->save();

        if ($session->guest_token_hash) {
            Cache::forget('chat:guest:block:token:' . $session->guest_token_hash);
        }
        if ($session->user_id) {
            Cache::forget('chat:user:block:' . $session->user_id);
        }

        // IP bisa dipakai bersama (kantor, warnet). Blokir IP hanya dicabut kalau tidak ada
        // spam lain dari IP yang sama yang blokirnya masih berlaku.
        $otherSpam = $session->guest_ip && ChatSession::withTrashed()
            ->whereKeyNot($session->id)
            ->where('status', ChatSession::STATUS_SPAM)
            ->where('guest_ip', $session->guest_ip)
            ->where('closed_at', '>', now()->subHours(self::GUEST_BLOCK_HOURS))
            ->exists();
        if ($session->guest_ip && ! $otherSpam) {
            Cache::forget('chat:guest:block:ip:' . $session->guest_ip);
        }

        ActivityLog::record('chat', 'unspam', "Membatalkan spam chat tamu {$session->customer_name}", ChatSession::class, $session->id);

        return true;
    }

    /**
     * Aksi massal dari inbox atasan. Sesi yang tidak memenuhi syarat aksinya dilewati.
     *
     * @return int jumlah sesi yang berhasil diproses
     */
    public function bulk(string $action, array $ids, User $admin): int
    {
        $done = 0;
        ChatSession::withTrashed()->whereKey($ids)->get()->each(function (ChatSession $s) use ($action, $admin, &$done) {
            $ok = match ($action) {
                'delete'      => $this->delete($s, $admin),
                'restore'     => $this->restore($s, $admin),
                'unspam'      => $this->unmarkSpam($s, $admin),
                'forceDelete' => $this->forceDelete($s, $admin),
                default       => false,
            };
            $done += (int) $ok;
        });

        return $done;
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
        return $session->status . ':' . ($session->admin_last_read_id ?? '-') . ($session->trashed() ? ':del' : '') . ':' . ($session->assigned_to ?? 'unassigned');
    }

    public function presentSession(ChatSession $session, ?User $viewer = null): array
    {
        $session->loadMissing('closer:id,name', 'deleter:id,name', 'assignedStaff:id,name');

        return [
            'id'                 => $session->id,
            'status'             => $session->status,
            'customer_name'      => $session->customer_name,
            'is_guest'           => $session->guest_token_hash !== null,
            'assigned_to'        => $session->assigned_to,
            'assigned_to_name'   => $session->assignedStaff?->name,
            'assigned_at'        => $session->assigned_at?->toIso8601String(),
            'is_mine'            => $viewer ? $session->assigned_to === $viewer->id : false,
            'can_claim'          => $session->isOpen() && $session->assigned_to !== ($viewer?->id),
            'can_release'        => $session->isOpen() && ($session->assigned_to === ($viewer?->id) || ($viewer?->can('chat-manage') ?? false)),
            'admin_last_read_id' => $session->admin_last_read_id,
            'created_at'         => $session->created_at?->toIso8601String(),
            'closed_at'          => $session->closed_at?->toIso8601String(),
            'closed_by_name'     => $session->closer?->name,
            'close_reason'       => $session->close_reason,
            'close_reason_label' => $session->closeReasonLabel(),
            'deleted_at'         => $session->deleted_at?->toIso8601String(),
            'deleted_by_name'    => $session->deleter?->name,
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
                'id'                 => $s->id,
                'created_at'         => $s->created_at?->toIso8601String(),
                'closed_at'          => $s->closed_at?->toIso8601String(),
                'closed_by_name'     => $s->closer?->name,
                'close_reason'       => $s->close_reason,
                'close_reason_label' => $s->closeReasonLabel(),
                'messages_count'     => $s->messages_count,
            ]);
    }

    /**
     * Daftar sesi untuk inbox admin.
     * Mendukung sistem potting: antrean baru, chat saya, dan pantauan supervisor (semua / per staf).
     */
    public function inbox(string $status, bool $awaitingOnly, ?string $search, string $scope = 'mine', ?string $staffId = null, ?User $user = null)
    {
        $query = $status === 'trashed'
            ? ChatSession::onlyTrashed()->with('deleter:id,name')->orderByDesc('deleted_at')
            : ChatSession::where('status', in_array($status, [ChatSession::STATUS_CLOSED, ChatSession::STATUS_SPAM], true) ? $status : ChatSession::STATUS_OPEN)
                ->orderByDesc('last_message_at');

        // Scoping potting untuk sesi terbuka:
        if ($status === ChatSession::STATUS_OPEN) {
            $isSupervisor = $user?->can('chat-manage') ?? false;

            if (! $isSupervisor) {
                // Staf biasa: hanya melihat antrean (unassigned) atau chat miliknya (mine)
                if ($scope === 'unassigned') {
                    $query->whereNull('assigned_to');
                } else {
                    $query->where('assigned_to', $user?->id ?? '');
                }
            } else {
                // Supervisor: bisa melihat 'all' (semua), 'unassigned' (antrean), 'mine' (milik sendiri), atau 'staff' (milik staf tertentu)
                if ($scope === 'unassigned') {
                    $query->whereNull('assigned_to');
                } elseif ($scope === 'mine' && $user) {
                    $query->where('assigned_to', $user->id);
                } elseif ($scope === 'staff' && $staffId) {
                    $query->where('assigned_to', $staffId);
                }
                // Jika scope 'all' (atau lainnya), tampilkan semua sesi terbuka
            }
        }

        return $query->with(['latestMessage', 'assignedStaff:id,name'])
            ->when($awaitingOnly && $status === ChatSession::STATUS_OPEN, fn ($q) => $q->where('awaiting_reply', true))
            ->when($search, fn ($q) => $q->where('customer_name', 'like', '%' . $search . '%'))
            ->simplePaginate(30)
            ->through(fn (ChatSession $s) => [
                'id'                 => $s->id,
                'customer_name'      => $s->customer_name,
                'is_guest'           => $s->guest_token_hash !== null,
                'status'             => $s->status,
                'assigned_to'        => $s->assigned_to,
                'assigned_to_name'   => $s->assignedStaff?->name,
                'assigned_at'        => $s->assigned_at?->toIso8601String(),
                'is_mine'            => $user ? $s->assigned_to === $user->id : false,
                'close_reason'       => $s->close_reason,
                'close_reason_label' => $s->closeReasonLabel(),
                'awaiting_reply'     => $s->awaiting_reply,
                'admin_unread'       => $s->admin_unread,
                'last_message_at'    => $s->last_message_at?->toIso8601String(),
                'deleted_at'         => $s->deleted_at?->toIso8601String(),
                'deleted_by_name'    => $s->deleter?->name,
                'last_message'       => $s->latestMessage ? [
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

        $isBlocked = Cache::has('chat:user:block:' . $user->id);
        $spamCount = ChatSession::where('user_id', $user->id)
            ->where(function ($q) {
                $q->where('status', ChatSession::STATUS_SPAM)
                    ->orWhereIn('close_reason', [ChatSession::CLOSE_TROLLING, ChatSession::CLOSE_SPAM]);
            })
            ->count();

        return [
            'name'         => $user->name,
            'email'        => $user->email,
            'since'        => $user->created_at?->toIso8601String(),
            'chat_blocked' => $isBlocked,
            'spam_count'   => $spamCount,
            'orders'       => Order::where('user_id', $user->id)->latest()->limit(3)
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

    private function appendMessage(ChatSession $session, ?User $sender, string $senderName, bool $isAdmin, string $body, ?array $ref = null): ChatMessage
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
            'sender_id'       => $sender?->id,
            'sender_name'     => $senderName,
            'is_admin'        => $isAdmin,
            'body'            => trim($body),
            'ref'             => $ref,
        ]);
        $message->id = $id;
        $message->save();

        return $message;
    }

    /** Pencarian katalog produk aktif untuk rekomendasi admin ke pelanggan. */
    public function searchProducts(string $q): Collection
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['primaryImage', 'skus']);

        if ($q !== '') {
            foreach (SearchTerms::split($q) as $term) {
                $query->where(function ($sq) use ($term) {
                    $sq->where('name', 'like', "%{$term}%")
                       ->orWhere('product_code', 'like', "%{$term}%")
                       ->orWhere('online_code', 'like', "%{$term}%");
                });
            }
        }

        return $query->latest('id')
            ->limit(20)
            ->get()
            ->map(function (Product $p) {
                $minPrice = (float) $p->skus->min('price');
                $stock = (int) $p->skus->sum('stock');

                return [
                    'id'          => $p->id,
                    'name'        => $p->name,
                    'price'       => $minPrice,
                    'price_label' => $minPrice > 0 ? 'Rp ' . number_format($minPrice, 0, ',', '.') : 'Hubungi CS',
                    'stock'       => $stock,
                    'image'       => $p->primaryImage?->image_path ? Storage::url($p->primaryImage->image_path) : null,
                ];
            });
    }

    /** Ubah {type, id} dari klien jadi kartu siap tampil. Ref yang tidak valid dibuang diam-diam. */
    private function resolveRef(?User $user, ?array $ref): ?array
    {
        if (! $ref) {
            return null;
        }

        if ($ref['type'] === 'product') {
            $product = Product::with(['primaryImage', 'skus'])->where('is_active', true)->find($ref['id']);

            if (! $product) {
                return null;
            }

            $minPrice = (float) $product->skus->min('price');
            $stock = (int) $product->skus->sum('stock');
            $priceLabel = $minPrice > 0 ? 'Rp ' . number_format($minPrice, 0, ',', '.') : null;

            return [
                'type'     => 'product',
                'title'    => $product->name,
                'subtitle' => $priceLabel . ($stock > 0 ? '' : ' · Stok Habis'),
                'url'      => '/product/' . $product->id,
                'image'    => $product->primaryImage?->image_path ? Storage::url($product->primaryImage->image_path) : null,
            ];
        }

        // Tamu tidak bisa membuktikan pesanan itu miliknya.
        if (! $user) {
            return null;
        }

        $order = Order::where('user_id', $user->id)->where('order_number', $ref['id'])->first();

        return $order ? [
            'type'     => 'order',
            'title'    => 'Pesanan #' . $order->order_number,
            'subtitle' => $order->status_label,
            'url'      => '/order/' . $order->order_number,
        ] : null;
    }

    private function dispatchRealtimeAndPush(ChatMessage $message): void
    {
        $session = ChatSession::with('assignedStaff:id,name')->find($message->chat_session_id);
        if (! $session) {
            return;
        }

        // 1. Broadcast Pusher Event (ChatMessageSent — synchronous agar jalan di shared hosting tanpa queue worker)
        try {
            if (ChatMessageSent::applyPusherConfig()) {
                event(new ChatMessageSent($session, $this->presentMessage($message)));
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal broadcast ChatMessageSent: ' . $e->getMessage());
        }

        // 2. Dispatch Web Push Notification (Service Worker)
        try {
            $webpushEnabled = filter_var(StoreSetting::get('webpush_enabled', true), FILTER_VALIDATE_BOOLEAN);
            if (! $webpushEnabled) {
                return;
            }

            if (! config('webpush.vapid.public_key')) {
                $publicKey = StoreSetting::get('webpush_vapid_public_key');
                if ($publicKey) {
                    config(['webpush.vapid.public_key' => $publicKey]);
                }
            }

            $target = StoreSetting::get('chat_notif_target', 'staff_only');

            if (! $message->is_admin) {
                // Pesan dari pelanggan/tamu:
                // Sistem potting: jika chat sudah di-claim staf tertentu, kirim push ke staf tersebut
                // dan superadmin. Jika belum di-claim (antrean baru), kirim ke seluruh staf.
                if ($session->assigned_to) {
                    $staffUsers = User::where(function ($q) use ($session) {
                        $q->whereKey($session->assigned_to)
                            ->orWhereHas('roles', fn ($r) => $r->where('name', 'superadmin'));
                    })->whereHas('pushSubscriptions')->get();
                } else {
                    $staffUsers = User::role(['superadmin', 'admin', 'sales'])
                        ->whereHas('pushSubscriptions')
                        ->get();
                }

                if ($staffUsers->isNotEmpty()) {
                    Notification::send($staffUsers, new ChatMessageWebPushNotification($session, $message));
                }
            } elseif ($target === 'staff_and_customer' && $session->user_id) {
                // Pesan dari staf ke pelanggan: kirim ke akun pelanggan jika target mengizinkan
                $customer = User::whereKey($session->user_id)
                    ->whereHas('pushSubscriptions')
                    ->first();

                if ($customer) {
                    $customer->notify(new ChatMessageWebPushNotification($session, $message));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim Web Push Notification: ' . $e->getMessage());
        }
    }
}
