<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointRedemption extends Model
{
    use HasUlids;

    public const STATUS_LABELS = [
        'pending'    => 'Menunggu',
        'processing' => 'Diproses',
        'completed'  => 'Selesai',
        'rejected'   => 'Ditolak',
    ];

    protected $fillable = ['user_id', 'point_reward_id', 'reward_name', 'points', 'status', 'admin_note'];

    protected $casts = ['points' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(PointReward::class, 'point_reward_id');
    }
}
