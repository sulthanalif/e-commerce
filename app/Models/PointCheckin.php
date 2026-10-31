<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PointCheckin extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'checked_on', 'streak', 'points'];

    protected $casts = [
        'checked_on' => 'date',
        'streak'     => 'integer',
        'points'     => 'integer',
    ];
}
