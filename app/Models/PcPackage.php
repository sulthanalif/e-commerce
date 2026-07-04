<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PcPackage extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'type',
        'budget_tier',
        'badge',
        'description',
        'is_active',
        'enforce_compatibility',
        'order',
    ];

    protected $casts = [
        'is_active'              => 'boolean',
        'enforce_compatibility'  => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(PcPackageItem::class, 'package_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
