<?php

namespace App\Services;

use App\Helpers\ImageHandler;
use App\Models\DiscountItem;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Harga diskon & data kartu produk yang sama untuk Shop dan Page Builder,
 * supaya harga yang tampil di halaman kustom tidak pernah beda dengan Shop.
 */
class ProductCardService
{
    /** discount_id → nama event, dimuat sekali per request */
    private ?array $eventNames = null;

    /** Product query siap pakai untuk card(): eager load + effective_price + sold_count. */
    public function query(): Builder
    {
        return Product::where('products.is_active', true)
            ->selectRaw('products.*, (' . self::effectivePriceSql() . ') as effective_price')
            ->with(['images', 'category', 'brand',
                'skus' => fn ($q) => $q->with([
                    'attributeValues.attribute',
                    'image',
                    'discountItems' => fn ($d) => $d->active(),
                ]),
            ])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->withSum([
                'orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereNotIn('status', ['cancelled'])),
            ], 'quantity');
    }

    public function skuFinalPrice($sku): array
    {
        $raw = (float) $sku->price;
        $di  = $sku->appliedDiscount();
        if (! $di) return ['price' => $raw, 'original' => null, 'discItem' => null, 'label' => null];

        $this->eventNames ??= Event::whereNotNull('discount_id')->pluck('name', 'discount_id')->toArray();

        return ['price' => $di->applyTo($raw), 'original' => $raw, 'discItem' => $di, 'label' => $this->eventNames[$di->discount_id] ?? null];
    }

    /** Return [discItem|null, discounted|null, bestSkuId|null, label|null, bestOriginal|null] */
    public function bestProductDiscount($skus): array
    {
        $best = $bestOriginal = $bestDiscItem = $bestSkuId = $bestLabel = null;
        foreach ($skus as $sku) {
            $info = $this->skuFinalPrice($sku);
            if ($info['original'] !== null && ($best === null || $info['price'] < $best)) {
                $best         = $info['price'];
                $bestOriginal = $info['original'];
                $bestDiscItem = $info['discItem'];
                $bestSkuId    = $sku->id;
                $bestLabel    = $info['label'];
            }
        }
        return [$bestDiscItem, $best, $bestSkuId, $bestLabel, $bestOriginal];
    }

    /**
     * Label diskon di kartu: nama event kalau diskonnya bagian dari event, selain itu persen potongan
     * dihitung dari harga asli vs harga akhir (diskon nominal juga jadi persen). Padanan JS: lib/discount.ts.
     */
    public static function saleBadge(?float $original, ?float $price, ?string $eventLabel): ?string
    {
        if (! $original || $price === null || $price >= $original) return null;
        if ($eventLabel) return $eventLabel;

        return '-' . max(1, (int) round((1 - $price / $original) * 100)) . '%';
    }

    /** Bentuk kartu produk yang dipakai frontend/Shop. Butuh relasi dari query(). */
    public function card(Product $p): array
    {
        [$discItem, $discounted, $bestSkuId, $discountLabel, $bestOriginal] = $this->bestProductDiscount($p->skus);

        return [
            'id'                  => $p->id,
            'sku_id'              => $bestSkuId ?? $p->skus->first()?->id,
            'name'                => $p->name,
            'brand'               => $p->brand?->name ?? '',
            'brand_slug'          => $p->brand?->slug ?? '',
            'category'            => $p->category?->slug ?? '',
            'image'               => ($img = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img : '/images/default.jpg',
            'min_price'           => (float) $p->skus->min('price'),
            'best_original_price' => $bestOriginal,
            'discount_type'       => $discItem?->type,
            'discount_value'      => $discItem ? (float) $discItem->value : null,
            'discounted_price'    => $discounted,
            'discount_label'      => $discountLabel,
            'rating'              => round((float) ($p->reviews_avg_rating ?? 0), 1),
            'reviews'             => $p->reviews_count ?? 0,
            'sold'                => (int) ($p->sold_count ?? 0),
            'specs'               => $p->skus->first()?->attributeValues->map(fn ($av) => $av->value)->toArray() ?? [],
            'skus'                => $p->skus->map(function ($sku) {
                $info = $this->skuFinalPrice($sku);
                return [
                    'id'             => $sku->id,
                    'sku_code'       => $sku->sku_code,
                    'price'          => $info['price'],
                    'original_price' => $info['original'],
                    'stock'          => (int) $sku->stock,
                    'discount_label' => $info['label'],
                    'image'          => $sku->image ? '/storage/' . $sku->image->image_path : null,
                    'attributes'     => $sku->attributeValues->map(fn ($av) => [
                        'name'  => $av->attribute?->name ?? '',
                        'value' => $av->value,
                    ])->values()->toArray(),
                ];
            })->values()->toArray(),
        ];
    }

    /**
     * Kartu untuk satu varian (SKU) saja: harga, diskon, stok, gambar, dan tombol beli
     * hanya dari SKU itu. Dipakai blok Produk di Page Builder saat admin memilih varian.
     */
    public function skuCard(Product $p, string $skuId): ?array
    {
        $sku = $p->skus->firstWhere('id', $skuId);
        if (! $sku) return null;

        $card    = $this->card((clone $p)->setRelation('skus', collect([$sku])));
        $variant = $sku->attributeValues->pluck('value')->filter()->implode(' / ');

        return [
            ...$card,
            'name'           => $variant ? "{$p->name} ({$variant})" : $p->name,
            'image'          => $sku->image ? '/storage/' . $sku->image->image_path : $card['image'],
            'variant_sku_id' => $sku->id,
            // Ditampilkan terpisah di kartu: nama produk dipotong 2 baris, jadi akhiran varian bisa hilang.
            'variant'        => $variant ?: $sku->sku_code,
        ];
    }

    /**
     * Harga efektif per produk dalam SQL: harga diskon termurah dari SKU yang sedang diskon,
     * kalau tidak ada pakai harga SKU termurah. Sama dengan bestProductDiscount() supaya
     * filter/sort di backend cocok dengan yang tampil.
     */
    public static function effectivePriceSql(): string
    {
        return "
            COALESCE(
                (SELECT MIN(" . self::discountedSkuPriceSql() . ")" . self::activeSkuDiscountsFromSql() . "),
                (SELECT MIN(ps2.price) FROM product_skus ps2 WHERE ps2.product_id = products.id)
            )
        ";
    }

    /** Persen diskon terbesar (0-100) di antara SKU produk; 0 kalau tidak ada diskon aktif. */
    public static function maxDiscountPercentSql(): string
    {
        return "
            COALESCE(
                (SELECT MAX((ps.price - " . self::discountedSkuPriceSql() . ") / NULLIF(ps.price, 0) * 100)" . self::activeSkuDiscountsFromSql() . "),
                0
            )
        ";
    }

    /** Harga satu SKU setelah satu diskon (alias ps/di), dibulatkan seperti DiscountItem. */
    private static function discountedSkuPriceSql(): string
    {
        return "LEAST(ps.price, GREATEST(0,
                    CEIL((CASE di.type
                        WHEN 'percentage' THEN ps.price * (1 - di.value / 100)
                        ELSE ps.price - di.value
                    END) / " . DiscountItem::ROUND_TO . ") * " . DiscountItem::ROUND_TO . "
                ))";
    }

    /** FROM/WHERE untuk diskon aktif per SKU produk ini. */
    private static function activeSkuDiscountsFromSql(): string
    {
        return "
                FROM product_skus ps
                JOIN discount_items di ON di.product_sku_id = ps.id
                JOIN discounts d ON d.id = di.discount_id
                    AND d.is_active = 1
                    AND CURDATE() BETWEEN d.start_date AND d.end_date
                WHERE ps.product_id = products.id
                    -- sama dengan ProductSku::discountCandidates: kalau SKU punya diskon prioritas aktif, diskon biasa diabaikan
                    AND (d.is_priority = 1 OR NOT EXISTS (
                        SELECT 1 FROM discount_items dip
                        JOIN discounts dp ON dp.id = dip.discount_id
                            AND dp.is_active = 1 AND dp.is_priority = 1
                            AND CURDATE() BETWEEN dp.start_date AND dp.end_date
                        WHERE dip.product_sku_id = ps.id
                    ))";
    }

    public static function onSaleExistsSql(): string
    {
        return "EXISTS (
            SELECT 1 FROM product_skus ps
            JOIN discount_items di ON di.product_sku_id = ps.id
            JOIN discounts d ON d.id = di.discount_id
                AND d.is_active = 1
                AND CURDATE() BETWEEN d.start_date AND d.end_date
            WHERE ps.product_id = products.id
        )";
    }
}
