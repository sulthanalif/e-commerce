<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductEvent extends Model
{
    use HasUlids;

    protected $table = 'product_events';

    protected $fillable = [
        'product_id',
        'event_type',
        'user_id',
        'session_id',
        'ip_address',
        'user_agent',
    ];

    /**
     * Memastikan string user agent tidak melebihi 255 karakter.
     */
    protected function userAgent(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : mb_substr($value, 0, 255));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
