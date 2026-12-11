<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penilaian 👍/👎 admin untuk jawaban Chat AI. */
class AiFeedback extends Model
{
    use HasUlids;

    protected $table = 'ai_feedback';

    protected $fillable = ['user_id', 'rating', 'question', 'answer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
