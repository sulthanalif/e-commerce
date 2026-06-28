<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClipperSubmission extends Model
{
    use HasUlids;

    protected $fillable = [
        'affiliate_id', 'clipper_job_id', 'title', 'description', 'video_url',
        'platform', 'video_id', 'status', 'safety_status',
        'view_count', 'likes_count', 'last_fetched_at', 'proof_screenshot',
        'rate_per_thousand', 'payment_amount', 'payment_status', 'admin_notes',
    ];

    protected $casts = [
        'last_fetched_at'   => 'datetime',
        'view_count'        => 'integer',
        'likes_count'       => 'integer',
        'rate_per_thousand' => 'decimal:2',
        'payment_amount'    => 'decimal:2',
    ];

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function clipperJob(): BelongsTo
    {
        return $this->belongsTo(ClipperJob::class);
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return match ($this->platform) {
            'youtube'   => $this->video_id ? "https://www.youtube.com/embed/{$this->video_id}" : null,
            'vimeo'     => $this->video_id ? "https://player.vimeo.com/video/{$this->video_id}" : null,
            default     => null,
        };
    }
}
