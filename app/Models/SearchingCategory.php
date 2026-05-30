<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class SearchingCategory extends Model
{
    use HasUlids;
    /**
     * Properti yang boleh diisi secara masal.
     */
    protected $fillable = [
        'subtitle',
        'title',
        'button_text',
        'button_link',
        'is_active',
        'max_display',
        'category_ids',
        'child_category_ids',
        'brand_ids',
    ];

    protected $casts = [
        'is_active'          => 'boolean',
        'max_display'        => 'integer',
        'category_ids'       => 'array',
        'child_category_ids' => 'array',
        'brand_ids'          => 'array',
    ];
}
