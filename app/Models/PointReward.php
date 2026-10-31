<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointReward extends Model
{
    use HasUlids;

    protected $fillable = ['product_id', 'name', 'description', 'image', 'points_cost', 'stock', 'is_active', 'order'];

    protected $casts = [
        'points_cost' => 'integer',
        'stock'       => 'integer',
        'is_active'   => 'boolean',
        'order'       => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Gambar sendiri kalau diunggah, kalau tidak pakai gambar utama produk. Path relatif ke /storage. */
    public function imagePath(): ?string
    {
        return $this->image ?? $this->product?->primaryImage?->image_path;
    }
}
