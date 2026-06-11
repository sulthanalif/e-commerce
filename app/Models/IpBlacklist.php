<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class IpBlacklist extends Model
{
    use HasUlids;

    protected $fillable = [
        'ip_address',
        'reason',
        'type',
        'blocked_until',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active'     => 'boolean',
        'blocked_until' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        if ($this->type === 'permanent') {
            return false;
        }

        return $this->blocked_until !== null && $this->blocked_until->isPast();
    }

    public function isEffectivelyBlocked(): bool
    {
        return $this->is_active && !$this->isExpired();
    }

    public static function isBlocked(string $ip): bool
    {
        return static::where('ip_address', $ip)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('type', 'permanent')
                  ->orWhere(function ($q2) {
                      $q2->where('type', 'temporary')
                         ->where('blocked_until', '>', now());
                  });
            })
            ->exists();
    }
}
