<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSpecBatchItem extends Model
{
    use HasUlids;

    protected $fillable = ['batch_id', 'product_id', 'had_specs', 'status', 'specs', 'old_specs', 'note'];

    protected $casts = ['had_specs' => 'boolean', 'specs' => 'array', 'old_specs' => 'array'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(AiSpecBatch::class, 'batch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
