<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClipperJob extends Model
{
    use HasUlids;

    protected $fillable = [
        'title', 'description', 'video_url', 'deadline',
        'rate_per_thousand', 'status', 'created_by',
    ];

    protected $casts = [
        'deadline'          => 'date',
        'rate_per_thousand' => 'decimal:2',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ClipperSubmission::class, 'clipper_job_id');
    }
}
