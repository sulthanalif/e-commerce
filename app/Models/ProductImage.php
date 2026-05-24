<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasUlids;

    protected $table = 'product_images';

    protected $fillable = [
        'product_id',
        'image_path',
        'order',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
