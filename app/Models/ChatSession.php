<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatSession extends Model
{
    // Soft delete: sesi terhapus hilang dari inbox, riwayat pelanggan, dan lookup tamu,
    // tapi masih bisa dipulihkan atasan (permission chat-restore).
    use HasUlids, SoftDeletes;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_SPAM = 'spam'; // tidak tampil di tab inbox mana pun

    public const CLOSE_RESOLVED = 'resolved';
    public const CLOSE_UNRESPONSIVE = 'unresponsive';
    public const CLOSE_TROLLING = 'trolling';
    public const CLOSE_SPAM = 'spam';
    public const CLOSE_OTHER = 'other';

    public const CLOSE_REASONS = [
        self::CLOSE_RESOLVED     => 'Selesai / Terjawab',
        self::CLOSE_UNRESPONSIVE => 'Tidak merespons',
        self::CLOSE_TROLLING     => 'Iseng / Trolling',
        self::CLOSE_SPAM         => 'Spam / Iklan',
        self::CLOSE_OTHER        => 'Lainnya',
    ];

    protected $fillable = [
        'user_id', 'guest_token_hash', 'guest_ip', 'customer_name', 'status', 'assigned_to', 'assigned_at',
        'last_message_at', 'awaiting_reply', 'user_unread', 'admin_unread', 'admin_last_read_id',
        'closed_by', 'closed_at', 'close_reason', 'deleted_by',
    ];

    protected $casts = [
        'last_message_at'    => 'datetime',
        'assigned_at'        => 'datetime',
        'closed_at'          => 'datetime',
        'awaiting_reply'     => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }

    public function latestMessage()
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany('id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isAssigned(): bool
    {
        return $this->assigned_to !== null;
    }

    public function isAssignedTo(?string $userId): bool
    {
        return $userId !== null && $this->assigned_to === $userId;
    }

    public function closeReasonLabel(): ?string
    {
        return $this->close_reason ? (self::CLOSE_REASONS[$this->close_reason] ?? $this->close_reason) : null;
    }
}
