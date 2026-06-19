<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Affiliate extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id', 'referral_code', 'status',
        'bank_name', 'bank_account_number', 'bank_account_name',
        'bio', 'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(AffiliateWithdrawal::class);
    }

    public function getApprovedEarningsAttribute(): float
    {
        return (float) $this->commissions()->whereIn('status', ['approved', 'paid'])->sum('commission_amount');
    }

    public function getPaidEarningsAttribute(): float
    {
        return (float) $this->withdrawals()->where('status', 'paid')->sum('amount');
    }

    public function getAvailableBalanceAttribute(): float
    {
        return $this->approved_earnings - $this->paid_earnings;
    }
}
