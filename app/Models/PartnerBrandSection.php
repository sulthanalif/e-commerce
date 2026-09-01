<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerBrandSection extends Model
{
    use HasUlids;

    protected $fillable = [
        'brand_id', 'brand_ids', 'product_ids', 'pinned_product_ids', 'start_date', 'end_date', 'is_active',
        'section_title',
        'banner_badge', 'banner_title', 'banner_subtitle',
        'banner_cta_text', 'banner_cta_link', 'banner_image',
        'banner_bg_from', 'banner_bg_to',
    ];

    protected $casts = [
        'brand_ids'          => 'array',
        'product_ids'        => 'array',
        'pinned_product_ids' => 'array',
        'start_date'  => 'date',
        'end_date'    => 'date',
        'is_active'   => 'boolean',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function getResolvedBrandIdsAttribute(): array
    {
        return !empty($this->brand_ids) ? $this->brand_ids : ($this->brand_id ? [$this->brand_id] : []);
    }
}
