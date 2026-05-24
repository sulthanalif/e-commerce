<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class GamingPc extends Model
{
    use HasUlids;
    protected $fillable = [
        'hero_title', 'hero_description', 'stats',
        'configurator_title', 'budgets', 'usages',
        'background_image', 'pc_image'
    ];

    protected $casts = [
        'stats' => 'array',
        'budgets' => 'array',
        'usages' => 'array',
    ];
}
