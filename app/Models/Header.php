<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Header extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = 'headers';

    protected $fillable = [
        'number',
        'email',
        'day_open',
        'hot_sale',
        'navbar',
        'navbar_style',
        'jumbotron',
        'stats',
        'footer'
    ];

    protected $casts = [
        'hot_sale' => 'array',
        'navbar' => 'array',
        'navbar_style' => 'array',
        'jumbotron' => 'array',
        'stats' => 'array',
        'footer' => 'array',
    ];

}
