<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Brand extends Model
{
    use HasUlids;

    protected $fillable = [
        'name',
        'slug',
        'logo',
        'description',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Boot function untuk menangani pembuatan Slug secara otomatis.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($brand) {
            if (empty($brand->slug)) {
                $brand->slug = Str::slug($brand->name);
            }
        });

        static::updating(function ($brand) {
            $brand->slug = Str::slug($brand->name);
        });
    }

    /**
     * Relasi ke Produk (Jika nanti Yang Mulia ingin menampilkan produk per Brand)
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
