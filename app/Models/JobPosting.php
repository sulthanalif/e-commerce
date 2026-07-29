<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosting extends Model
{
    use HasUlids;

    protected $fillable = [
        'job_category_id', 'title', 'slug', 'employment_type', 'location_type',
        'location', 'description', 'requirements', 'benefits', 'salary_range',
        'quota', 'published_at', 'expired_at', 'is_active',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'quota'        => 'integer',
        'published_at' => 'datetime',
        'expired_at'   => 'datetime',
    ];

    protected $appends = ['is_expired'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expired_at !== null && $this->expired_at->isPast();
    }

    /** Lolos gating penuh: bisa dibuka detailnya dan dilamar. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->listed()
            ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>=', now()));
    }

    /**
     * Boleh muncul di daftar publik — termasuk yang sudah kedaluwarsa.
     * Yang kedaluwarsa tetap tampil tapi tidak bisa diklik/dilamar.
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
