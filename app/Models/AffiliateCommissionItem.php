<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateCommissionItem extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['commission_id', 'sku_code', 'quantity', 'unit_price', 'commission_rate', 'commission_amount', 'source'];

    protected $casts = [
        'unit_price'       => 'decimal:2',
        'commission_rate'  => 'decimal:4',
        'commission_amount' => 'decimal:2',
    ];

    public function commission(): BelongsTo
    {
        return $this->belongsTo(AffiliateCommission::class, 'commission_id');
    }
}
