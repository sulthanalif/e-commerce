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

    /** Diskon yang event-nya aktif hari ini. */
    public function scopeActive($query)
    {
        return $query->whereHas('discount', fn ($q) => $q
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
        );
    }

    /** Harga akhir setelah diskon ini diterapkan. */
    public function applyTo(float $price): float
    {
        return $this->type === 'percentage'
            ? round($price * (1 - $this->value / 100))
            : max(0, $price - (float) $this->value);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function productSku(): BelongsTo
    {
        return $this->belongsTo(ProductSku::class);
    }
}
