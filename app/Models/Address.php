<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Address extends Model
{
    use HasUlids;

    protected $table = 'addresses';

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $address) {
            $address->slug = Str::slug($address->label) . '-' . Str::random(8);
        });
    }

    protected $fillable = [
        'user_id',
        'label',
        'receiver_name',
        'phone_number',
        'province',
        'city',
        'district',
        'village',
        'postal_code',
        'full_address',
        'is_default',
        'shipper_area_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
