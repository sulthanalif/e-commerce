<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'product_code',
        'name',
        'slug',
        'description',
        'short_description',
        'warranty',
        'tags',
        'length',
        'width',
        'height',
        'brand_id',
        'is_active',
        'is_featured',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'is_featured' => 'boolean',
        'tags'        => 'array',
        'length'      => 'decimal:2',
        'width'       => 'decimal:2',
        'height'      => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function skus()
    {
        return $this->hasMany(ProductSku::class);
    }

    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class)->latest();
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function discountItems()
    {
        return $this->hasMany(DiscountItem::class);
    }
}
