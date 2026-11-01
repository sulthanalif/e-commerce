<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $fillable = ['chat_session_id', 'sender_id', 'sender_name', 'is_admin', 'body', 'ref'];

    protected $casts = [
        'is_admin' => 'boolean',
        'ref'      => 'array',
    ];

    public function session()
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
