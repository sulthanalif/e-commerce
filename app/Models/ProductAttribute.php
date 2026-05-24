<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    use HasUlids;

    protected $table = 'product_attributes';

    protected $fillable = [
        'name'  
    ];

    public function values()
    {
        return $this->hasMany(ProductAttributeValue::class, 'attribute_id');
    }
}
