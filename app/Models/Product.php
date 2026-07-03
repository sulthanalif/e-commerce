<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasUlids;

    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'product_code',
        'online_code',
        'name',
        'slug',
        'description',
        'specifications',
        'short_description',
        'warranty',
        'tags',
        'attribute_names',
        'brand_id',
        'is_active',
        'is_featured',
        'performance_data',
    ];

    protected $casts = [
        'is_active'        => 'boolean',
        'is_featured'      => 'boolean',
        'tags'             => 'array',
        'attribute_names'  => 'array',
        'specifications'   => 'array',
        'performance_data' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('order');
    }

    public function skus()
    {
        return $this->hasMany(ProductSku::class);
    }

    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class)->orderBy('order');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function compatibleProducts()
    {
        return $this->belongsToMany(self::class, 'product_compatibilities', 'product_id', 'compatible_product_id')
            ->withTimestamps();
    }

    public function discountItems()
    {
        return $this->hasManyThrough(DiscountItem::class, ProductSku::class, 'product_id', 'product_sku_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class)->where('is_approved', true)->latest();
    }

    public function orderItems()
    {
        return $this->hasManyThrough(OrderItem::class, ProductSku::class, 'product_id', 'product_sku_id');
    }
}
