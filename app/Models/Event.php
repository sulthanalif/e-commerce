<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Event extends Model
{
    use HasUlids;

    protected $fillable = [
        'name', 'slug', 'type', 'start_date', 'end_date',
        'is_active', 'sort_order', 'headline', 'subheadline',
        'theme_color', 'banner_image', 'config', 'discount_id',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date'   => 'datetime',
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
        'config'     => 'array',
    ];

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'event_products')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q
                ->whereNull('start_date')
                ->orWhereDate('start_date', '<=', today())
            )
            ->where(fn ($q) => $q
                ->whereNull('end_date')
                ->orWhereDate('end_date', '>=', today())
            );
    }

}
