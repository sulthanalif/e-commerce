<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Footer extends Model
{
    use HasUlids;
    protected $table = 'footers';

    protected $fillable = [
        'logo',
        'description',
        'social_links',
        'phone',
        'email',
        'opening_hours',
        'address',
        'menu_columns',
        'brand_ids',
        'copyright',
        'policy_links',
    ];

    protected $casts = [
        'social_links' => 'array',
        'menu_columns' => 'array',
        'brand_ids'    => 'array', // Menyimpan ID Brand yang dipilih
        'policy_links' => 'array',
    ];
}
