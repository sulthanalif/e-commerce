<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Affiliate extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id', 'referral_code', 'status',
        'bank_name', 'bank_account_number', 'bank_account_name',
        'bio', 'nik', 'approved_at', 'commission_rate',
    ];

    protected $casts = [
        'approved_at'     => 'datetime',
        'commission_rate' => 'decimal:2',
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

    public function commissionRules(): BelongsToMany
    {
        return $this->belongsToMany(AffiliateCommissionRule::class, 'affiliate_commission_rule_affiliates', 'affiliate_id', 'rule_id');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(AffiliateBankAccount::class);
    }

    public function clipperSubmissions(): HasMany
    {
        return $this->hasMany(ClipperSubmission::class);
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
        $pendingWithdrawal = (float) $this->withdrawals()->where('status', 'pending')->sum('amount');
        $approvedOnly      = (float) $this->commissions()->where('status', 'approved')->sum('commission_amount');

        // paid_earnings = withdrawals paid; approvedOnly excludes commissions already marked 'paid' directly
        return $approvedOnly - $this->paid_earnings - $pendingWithdrawal;
    }
}
