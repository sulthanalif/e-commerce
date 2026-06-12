<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    use HasUlids;

    protected $fillable = [
        'order_id', 'product_sku_id', 'quantity',
        'price_at_purchase', 'product_name', 'sku_code', 'product_image',
        'discount_item_id',
    ];

    protected $casts = ['price_at_purchase' => 'decimal:2'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function productSku(): BelongsTo
    {
        return $this->belongsTo(ProductSku::class);
    }

    public function discountItem(): BelongsTo
    {
        return $this->belongsTo(DiscountItem::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(ProductReview::class, 'order_item_id');
    }
}
