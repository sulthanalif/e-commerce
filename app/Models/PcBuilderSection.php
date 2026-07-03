<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PcBuilderSection extends Model
{
    use HasUlids;

    protected $fillable = [
        'hero_badge',
        'hero_title',
        'hero_desc',
        'how_it_works',
        'faq',
    ];

    protected $casts = [
        'how_it_works' => 'array',
        'faq'          => 'array',
    ];
}
