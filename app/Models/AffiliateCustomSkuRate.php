<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateCustomSkuRate extends Model
{
    use HasUlids;

    protected $fillable = ['affiliate_id', 'sku_code', 'commission_rate'];
    protected $casts    = ['commission_rate' => 'decimal:2'];

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }
}
