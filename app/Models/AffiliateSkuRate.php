<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AffiliateSkuRate extends Model
{
    use HasUlids;

    protected $fillable = ['sku_code', 'commission_rate'];

    protected $casts = ['commission_rate' => 'decimal:2'];
}
