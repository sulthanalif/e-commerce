<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountItem extends Model
{
    use HasUlids;

    protected $fillable = [
        'discount_id',
        'product_sku_id',
        'type',
        'value',
        'max_qty',
    ];

    protected $casts = [
        'value'   => 'decimal:2',
        'max_qty' => 'integer',
    ];

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function productSku(): BelongsTo
    {
        return $this->belongsTo(ProductSku::class);
    }
}
