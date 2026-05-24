<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PcPackageItem extends Model
{
    use HasUlids;

    protected $fillable = [
        'package_id',
        'product_id',
        'component_slot',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function package()
    {
        return $this->belongsTo(PcPackage::class);
    }
}
