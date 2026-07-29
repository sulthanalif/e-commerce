<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bentuk rakitan PC (PC, PC Mini, PC AIO). Menentukan aturan kompatibilitas
 * mana yang berlaku, dan mengelompokkan paket PC Builder.
 */
class PcBuilderCategory extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function packages(): HasMany
    {
        return $this->hasMany(PcPackage::class, 'builder_category_id');
    }
}
