<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    use HasUlids;

    protected $fillable = [
        'code', 'name', 'description', 'type', 'discount_type',
        'discount_value', 'max_discount', 'min_order', 'quota',
        'used_count', 'per_user_limit', 'start_date', 'end_date', 'is_active',
        'never_ordered', 'max_registration_days',
    ];

    protected $casts = [
        'discount_value'       => 'decimal:2',
        'max_discount'         => 'decimal:2',
        'min_order'            => 'decimal:2',
        'start_date'           => 'datetime',
        'end_date'             => 'datetime',
        'is_active'            => 'boolean',
        'never_ordered'        => 'boolean',
        'max_registration_days'=> 'integer',
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'voucher_products');
    }

    public function isValid(): bool
    {
        if (! $this->is_active) return false;
        if ($this->start_date && $this->start_date->isFuture()) return false;
        if ($this->end_date && $this->end_date->isPast()) return false;
        if ($this->quota !== null && $this->used_count >= $this->quota) return false;

        return true;
    }

    public function calculateDiscount(float $subtotal, float $shippingCost = 0): float
    {
        $baseValue = $this->type === 'shipping_discount' ? $shippingCost : $subtotal;

        // Gratis ongkir dengan nilai fixed 0 = gratis penuh seluruh ongkir.
        if ($this->type === 'shipping_discount'
            && $this->discount_type === 'fixed'
            && (float) $this->discount_value <= 0) {
            return $shippingCost;
        }

        if ($this->discount_type === 'percentage') {
            $amount = $baseValue * ($this->discount_value / 100);
            if ($this->max_discount) {
                $amount = min($amount, (float) $this->max_discount);
            }
            return $amount;
        }

        return min((float) $this->discount_value, $baseValue);
    }

    public function hasProductRestrictions(): bool
    {
        return $this->products()->exists();
    }
}
