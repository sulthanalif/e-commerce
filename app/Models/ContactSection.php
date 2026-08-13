<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ContactSection extends Model
{
    use HasUlids;

    protected $fillable = [
        'hero_title', 'hero_subtitle',
        'info_title', 'info_desc', 'whatsapp_label',
        'phone', 'email', 'address', 'maps_link', 'social_links',
        'hours',
        'form_title', 'form_desc', 'topics',
    ];

    protected $casts = [
        'hours'        => 'array',
        'social_links' => 'array',
        'topics'       => 'array',
    ];
}
