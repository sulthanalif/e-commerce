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
        'max_display',
        'is_active',
    ];

    protected $casts = [
        'category_ids' => 'array', // Otomatis menjadi array saat dipanggil di Vue
        'is_active' => 'boolean',
        'max_display' => 'integer',
    ];
}
