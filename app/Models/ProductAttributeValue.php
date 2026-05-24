<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ProductAttributeValue extends Model
{
    use HasUlids;

    protected $table = 'product_attribute_values';

    protected $fillable = [
        'product_sku_id',
        'attribute_id',
        'value',
    ];

    public function attribute()
    {
        return $this->belongsTo(ProductAttribute::class, 'attribute_id');
    }

    public function sku()
    {
        return $this->belongsTo(ProductSku::class, 'product_sku_id');
    }
}
