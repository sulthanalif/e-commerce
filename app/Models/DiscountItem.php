<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountItem extends Model
{
    use HasUlids;

    protected $fillable = [
        'discount_id',
        'product_sku_id',
        'type',
        'value',
        'max_qty',
    ];

    // is_priority dibutuhkan setiap kali diskon untuk SKU dipilih (ProductSku::discountCandidates).
    protected $with = ['discount'];

    protected $casts = [
        'value'   => 'decimal:2',
        'max_qty' => 'integer',
    ];

    /** Diskon yang event-nya aktif hari ini. */
    public function scopeActive($query)
    {
        return $query->whereHas('discount', fn ($q) => $q
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
        );
    }

    /** Harga diskon dibulatkan ke atas ke kelipatan ini supaya harganya rapi (Rp 8.602.500 → Rp 8.603.000). */
    public const ROUND_TO = 1000;

    /** Harga akhir setelah diskon ini diterapkan. */
    public function applyTo(float $price): float
    {
        return self::discountedPrice($this->type, (float) $this->value, $price);
    }

    /**
     * Satu-satunya rumus harga diskon. Kartu produk, keranjang, checkout dan order semua lewat sini
     * (versi SQL-nya di ProductCardService::effectivePriceSql), supaya harga yang tampil = yang dibayar.
     * Pembulatan ke atas tidak pernah melebihi harga asli.
     */
    public static function discountedPrice(string $type, float $value, float $price): float
    {
        $raw = $type === 'percentage' ? $price * (1 - $value / 100) : $price - $value;

        return (float) min($price, max(0, ceil($raw / self::ROUND_TO) * self::ROUND_TO));
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function productSku(): BelongsTo
    {
        return $this->belongsTo(ProductSku::class);
    }
}
