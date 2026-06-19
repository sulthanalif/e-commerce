<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AffiliateCommissionRule extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'type', 'commission_rate', 'is_active', 'start_date', 'end_date'];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'is_active'       => 'boolean',
        'start_date'      => 'date',
        'end_date'        => 'date',
    ];

    /** active | scheduled | expired | inactive */
    public function getEffectiveStatusAttribute(): string
    {
        if (! $this->is_active) return 'inactive';
        $now = now()->startOfDay();
        if ($this->start_date && $this->start_date->gt($now)) return 'scheduled';
        if ($this->end_date   && $this->end_date->lt($now))   return 'expired';
        return 'active';
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'affiliate_commission_rule_categories', 'rule_id', 'category_id')
            ->withPivot('commission_rate');
    }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'affiliate_commission_rule_brands', 'rule_id', 'brand_id')
            ->withPivot('commission_rate');
    }

    public function skus(): HasMany
    {
        return $this->hasMany(AffiliateCommissionRuleSku::class, 'rule_id');
    }

    public function affiliates(): BelongsToMany
    {
        return $this->belongsToMany(Affiliate::class, 'affiliate_commission_rule_affiliates', 'rule_id', 'affiliate_id');
    }
}
