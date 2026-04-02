<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchingCategory extends Model
{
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
    ];

    /**
     * Konversi tipe data otomatis.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'max_display' => 'integer',
    ];
}
