<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateBankAccount extends Model
{
    use HasUlids;

    protected $fillable = [
        'affiliate_id', 'bank_name', 'bank_custom_name',
        'bank_account_number', 'bank_account_name', 'is_default',
    ];

    protected $casts = ['is_default' => 'boolean'];

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->bank_name === 'Lainnya' ? ($this->bank_custom_name ?? 'Lainnya') : $this->bank_name;
    }
}
