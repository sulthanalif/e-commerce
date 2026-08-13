<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ProductImport extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'file_path',
        'summary',
        'errors',
    ];

    protected $casts = [
        'errors' => 'array',
    ];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
