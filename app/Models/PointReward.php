<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PointReward extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'description', 'image', 'points_cost', 'stock', 'is_active', 'order'];

    protected $casts = [
        'points_cost' => 'integer',
        'stock'       => 'integer',
        'is_active'   => 'boolean',
        'order'       => 'integer',
    ];
}
