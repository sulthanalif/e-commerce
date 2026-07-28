<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** Halaman Portfolio — satu baris saja (singleton). */
class Portfolio extends Model
{
    use HasUlids;

    protected $fillable = [
        'name', 'is_active',
        'tagline', 'hero_description', 'story',
        'hero_image',
        'config', 'feature_blocks', 'gallery', 'specs', 'pc_package_ids',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'config'         => 'array',
        'feature_blocks' => 'array',
        'gallery'        => 'array',
        'specs'          => 'array',
        'pc_package_ids' => 'array',
    ];

    public static function singleton(): self
    {
        return static::firstOrCreate([], ['name' => 'Portfolio']);
    }
}
