<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /** Kata pencarian yang diproses; sisanya diabaikan agar query tetap murah. */
    public const MAX_SEARCH_TERMS = 6;

    /**
     * Pencarian produk per kata, bukan per frasa.
     *
     * Dipakai bersama oleh katalog publik (`ShopController`) dan katalog admin
     * (`ProductService`) supaya perilakunya tidak pernah melenceng satu sama lain.
     *
     * `LIKE %{seluruh input}%` menuntut kata-katanya berdampingan persis, sehingga
     * "monitor 27" tidak menemukan `Monitor MSI LED IPS MAG 272QPF E20 - WQHD 27" Inch`.
     * Di sini input dipecah jadi kata: **setiap** kata wajib cocok (AND), tapi boleh
     * cocok di kolom mana pun (OR), jadi urutan dan jarak antar kata tidak jadi masalah.
     *
     * Ikut menambahkan kolom `search_score` untuk pengurutan relevansi. Pemanggil
     * **wajib** sudah punya select dasar (mis. `select('products.*')`) — kalau tidak,
     * `selectRaw` di sini akan jadi satu-satunya kolom yang diambil.
     *
     * @param string[] $extraColumns kolom tambahan di tabel products, mis. online_code
     */
    public function scopeSearchTerms(Builder $query, ?string $search, array $extraColumns = []): Builder
    {
        $search = trim((string) $search);
        if ($search === '') {
            return $query;
        }

        $terms = array_slice(
            array_filter(preg_split('/\s+/', $search) ?: []),
            0,
            self::MAX_SEARCH_TERMS
        );

        $scoreSql      = [];
        $scoreBindings = [];

        foreach ($terms as $term) {
            // % dan _ adalah wildcard LIKE. Tanpa di-escape, mengetik "50%"
            // berubah jadi pola tangkap-semua.
            $escaped = addcslashes($term, '%_\\');
            $like    = "%{$escaped}%";

            // Nama yang DIAWALI kata kunci dapat bobot lebih besar. Nama produk di
            // katalog ini diawali jenis barangnya ("Monitor ...", "Memory ..."),
            // jadi cari "monitor" seharusnya menaruh monitor di atas barang lain
            // yang kebetulan menyebut monitor ("Packing Kayu 32 Inch Monitor").
            $scoreSql[]      = '(CASE WHEN products.name LIKE ? THEN 3 ELSE 0 END)';
            $scoreBindings[] = "{$escaped}%";

            $scoreSql[]      = '(CASE WHEN products.name LIKE ? THEN 1 ELSE 0 END)';
            $scoreBindings[] = $like;

            $query->where(function ($q) use ($like, $extraColumns) {
                // sku_code sengaja TIDAK dicari. Kode SKU itu identifier internal
                // berbentuk gabungan, dan substring di dalamnya bikin hasil ngawur:
                // "PRD-MSI-MINIPC-0002-NONMONITOR-BAREBONETANPASSDRAM" ikut cocok
                // untuk kata "monitor" maupun "ram".
                $q->where('products.name', 'like', $like)
                    ->orWhere('products.product_code', 'like', $like)
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', $like))
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', $like));

                foreach ($extraColumns as $col) {
                    $q->orWhere("products.{$col}", 'like', $like);
                }
            });
        }

        return $query->selectRaw(
            '(' . implode(' + ', $scoreSql) . ') as search_score',
            $scoreBindings
        );
    }
}
