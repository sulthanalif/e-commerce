<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasUlids;
    protected $table = 'testimonials';

    protected $fillable = [
        'subtitle',
        'title',
        'list', // Nama field hamba persingkat menjadi list agar tidak redundan dengan nama model
        'rating_score',
        'rating_count_text',
        'stats',
    ];

    protected $casts = [
        'list'  => 'array',
        'stats' => 'array',
    ];
}
