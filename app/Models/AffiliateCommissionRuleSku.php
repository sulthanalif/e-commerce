<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateCommissionRuleSku extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['rule_id', 'sku_code', 'commission_rate', 'is_excluded'];

    protected $casts = ['commission_rate' => 'decimal:2', 'is_excluded' => 'boolean'];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AffiliateCommissionRule::class, 'rule_id');
    }
}
