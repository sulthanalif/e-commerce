<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogPostView extends Model
{
    use HasUlids;

    protected $fillable = [
        'blog_post_id',
        'user_id',
        'ip_address',
        'user_agent',
        'viewed_date',
    ];

    protected $casts = [
        'viewed_date' => 'date',
    ];

    /**
     * Kolom user_agent varchar(255), sedangkan UA browser dalam-aplikasi (Instagram, TikTok)
     * bisa jauh lebih panjang dan bikin insert gagal (SQLSTATE 22001) — halaman blog jadi 500.
     */
    protected function userAgent(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : mb_substr($value, 0, 255));
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
