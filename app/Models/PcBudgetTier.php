<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Rentang budget yang bisa dipilih pengunjung di /pc-builder dan admin di form paket.
 *
 * `key` = nilai yang tersimpan di `pc_packages.budget_tier`. Terkunci setelah dibuat.
 */
class PcBudgetTier extends Model
{
    use HasUlids;

    protected $fillable = [
        'key', 'title', 'label', 'description', 'tag', 'icon',
        'min_price', 'max_price', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'min_price'  => 'integer',
        'max_price'  => 'integer',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Tier mana yang cocok untuk sebuah total harga. Dipakai form paket admin untuk
     * menebak tier dari total komponen — dulu ambangnya hardcode di dua tempat
     * (PcPackageService::classifyBudget dan BUDGET_RANGES di Form.vue).
     */
    public static function classify(float $total): ?string
    {
        return static::active()->get()
            ->first(fn (self $t) => $total >= $t->min_price
                && ($t->max_price === null || $total < $t->max_price))
            ?->key;
    }
}
