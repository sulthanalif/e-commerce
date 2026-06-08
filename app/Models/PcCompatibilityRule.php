<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PcCompatibilityRule extends Model
{
    use HasUlids;

    protected $table = 'pc_compatibility_rules';

    protected $fillable = [
        'name',
        'slot_a',
        'attribute_a',
        'slot_b',
        'attribute_b',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
