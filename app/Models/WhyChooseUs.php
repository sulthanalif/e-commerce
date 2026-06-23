<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class WhyChooseUs extends Model
{
    use HasUlids;
    // Tabel tunggal untuk pengaturan section ini
    protected $table = 'why_choose_us';

    protected $fillable = [
        'subtitle',
        'title',
        'description',
        'features',
        'image',
        'consultation_title',
        'consultation_description',
        'consultation_button_text',
        'consultation_button_link',
    ];

    protected $casts = [
        'features' => 'array', // Otomatis menjadi array untuk diproses di Vue
    ];
}
