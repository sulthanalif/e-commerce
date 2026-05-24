<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class HelpSupport extends Model
{
    use HasUlids;

    protected $fillable = [
        'hero_title',
        'hero_subtitle',
        'is_team_online',
        'open_time',
        'close_time',
        'online_label',
        'whatsapp_number',
        'whatsapp_message',
        'whatsapp_cta_label',
        'whatsapp_cta_desc',
        'phone_number',
        'email_address',
        'faq',
        'footer_text',
    ];

    protected $casts = [
        'is_team_online' => 'boolean',
        'faq'            => 'array',
    ];
}
