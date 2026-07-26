<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Series extends Model
{
    use HasUlids;

    protected $table = 'series';

    protected $fillable = [
        'name', 'slug', 'is_active', 'sort_order',
        'tagline', 'hero_description', 'story',
        'theme_color', 'hero_image',
        'config', 'feature_blocks', 'gallery', 'specs', 'product_ids',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'sort_order'     => 'integer',
        'config'         => 'array',
        'feature_blocks' => 'array',
        'gallery'        => 'array',
        'specs'          => 'array',
        'product_ids'    => 'array',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
