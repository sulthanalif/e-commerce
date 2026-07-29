<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use App\Models\ProductSku;

class PcPackageItem extends Model
{
    use HasUlids;

    protected $fillable = [
        'package_id',
        'product_sku_id',
        'component_slot',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function sku()
    {
        return $this->belongsTo(ProductSku::class, 'product_sku_id');
    }

    public function package()
    {
        return $this->belongsTo(PcPackage::class);
    }
}
