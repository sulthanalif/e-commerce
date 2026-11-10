<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    use HasUlids;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_SPAM = 'spam'; // tidak tampil di tab inbox mana pun

    protected $fillable = [
        'user_id', 'guest_token_hash', 'guest_ip', 'customer_name', 'status', 'last_message_at', 'awaiting_reply',
        'user_unread', 'admin_unread', 'admin_last_read_id', 'closed_by', 'closed_at',
    ];

    protected $casts = [
        'last_message_at'    => 'datetime',
        'closed_at'          => 'datetime',
        'awaiting_reply'     => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by');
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
}
