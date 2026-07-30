<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu slot komponen milik sebuah kategori builder — mis. "PC AIO punya slot MONITOR".
 *
 * `slot_key` adalah kunci yang tersimpan di `pc_package_items.component_slot`, bukan
 * `category_id`. Lihat catatan di migration pembuat tabel ini.
 */
class PcBuilderCategoryComponent extends Model
{
    use HasUlids;

    protected $fillable = [
        'builder_category_id',
        'category_id',
        'slot_key',
        'sort_order',
        'is_multi',
    ];

    protected $casts = [
        'is_multi'   => 'boolean',
        'sort_order' => 'integer',
    ];

    public function builderCategory(): BelongsTo
    {
        return $this->belongsTo(PcBuilderCategory::class, 'builder_category_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
