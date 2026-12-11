<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Proses pindah spek dari deskripsi ke spek produk, dimulai dari chat AI. */
class AiSpecBatch extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'status', 'existing_mode', 'applied_at'];

    protected $casts = ['applied_at' => 'datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(AiSpecBatchItem::class, 'batch_id');
    }
}
