<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class LegalPolicy extends Model
{
    use HasUlids;

    protected $fillable = [
        'key',
        'title',
        'slug',
        'summary',
        'content',
        'meta_title',
        'meta_description',
        'is_active',
        'last_updated_at',
    ];

    protected $casts = [
        'is_active'       => 'boolean',
        'last_updated_at' => 'date',
    ];
}
