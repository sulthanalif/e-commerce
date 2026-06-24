<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AffiliateSection extends Model
{
    use HasUlids;

    protected $table = 'affiliate_section';

    protected $fillable = [
        'hero_title', 'hero_subtitle', 'benefits',
        'how_to_register', 'how_commission_works', 'how_to_withdraw',
        'faq', 'clipper_section', 'cta_text', 'is_active',
    ];

    protected $casts = [
        'benefits'             => 'array',
        'how_to_register'      => 'array',
        'how_commission_works' => 'array',
        'how_to_withdraw'      => 'array',
        'faq'                  => 'array',
        'clipper_section'      => 'array',
        'is_active'            => 'boolean',
    ];
}
