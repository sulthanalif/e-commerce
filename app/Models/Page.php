<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasUlids;

    public const TYPE_PAGE     = 'page';
    public const TYPE_REDIRECT = 'redirect';
    public const TYPES         = [self::TYPE_PAGE, self::TYPE_REDIRECT];

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUSES         = [self::STATUS_DRAFT, self::STATUS_PUBLISHED];

    public const LAYOUT_LANDING = 'landing'; // navbar + footer toko
    public const LAYOUT_BLANK   = 'blank';   // tanpa navbar/footer
    public const LAYOUTS        = [self::LAYOUT_LANDING, self::LAYOUT_BLANK];

    protected $fillable = [
        'title', 'slug', 'type', 'redirect_to', 'redirect_code', 'blocks',
        'meta_title', 'meta_description', 'layout', 'status',
    ];

    protected $casts = [
        'blocks'        => 'array',
        'redirect_code' => 'integer',
    ];
}
