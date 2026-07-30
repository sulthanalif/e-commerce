<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Peruntukan rakitan (gaming, kreator, office, …) yang dipilih pengunjung di langkah
 * "Kebutuhan" dan admin di form paket.
 *
 * `key` = nilai yang tersimpan di `pc_packages.type`. Terkunci setelah dibuat.
 */
class PcPackageType extends Model
{
    use HasUlids;

    protected $fillable = [
        'key', 'title', 'label', 'description', 'chips', 'icon',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'chips'      => 'array',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
