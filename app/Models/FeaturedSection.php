<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class FeaturedSection extends Model
{
    use HasUlids;
    protected $fillable = [
        'subtitle',
        'title',
        'button_text',
        'button_link',
        'category_ids',
        'product_ids',
        'pinned_product_ids',
        'max_display',
        'is_active',
    ];

    protected $casts = [
        'category_ids' => 'array',
        'product_ids' => 'array',
        'pinned_product_ids' => 'array',
        'is_active' => 'boolean',
        'max_display' => 'integer',
    ];
}
