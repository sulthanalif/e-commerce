<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use App\Models\ProductImage;

class ProductSku extends Model
{
    use HasUlids;

    protected $table = 'product_skus';

    protected $fillable = [
        'product_id',
        'image_id',
        'sku_code',
        'warehouse_sku',
        'price',
        'stock',
        'weight',
        'length',
        'width',
        'height',
    ];

    protected $casts = [
        'price'      => 'decimal:2',
        'weight'     => 'decimal:2',
        'length'     => 'decimal:2',
        'width'      => 'decimal:2',
        'height'     => 'decimal:2',
    ];
        
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function image()
    {
        return $this->belongsTo(ProductImage::class, 'image_id');
    }

    public function attributeValues()
    {
        return $this->hasMany(ProductAttributeValue::class, 'product_sku_id');
    }

    public function discountItems()
    {
        return $this->hasMany(DiscountItem::class);
    }

    /**
     * Urutan pakai diskon dari discountItems yang sudah di-load (pemanggil yang menyaring aktif/tanggal):
     * diskon prioritas dulu, lalu harga akhir termurah. Versi SQL-nya di ProductCardService::effectivePriceSql.
     */
    public function discountCandidates()
    {
        $price = (float) $this->price;

        return $this->discountItems
            ->sortBy(fn (DiscountItem $di) => [$di->discount?->is_priority ? 0 : 1, $di->applyTo($price)])
            ->values();
    }

    /** Diskon yang dipakai SKU ini. */
    public function appliedDiscount(): ?DiscountItem
    {
        return $this->discountCandidates()->first();
    }
}
