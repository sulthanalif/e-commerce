<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class ActivityLog extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id',
        'actor_label',
        'module',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'subject_label',
        'ip_address',
        'user_agent',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    /** Batas item yang disimpan per log — bulk 1000 produk tidak perlu masuk semua. */
    // ponytail: cap di sini, pindah ke tabel detail kalau butuh audit penuh
    public const MAX_ITEMS = 200;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catat satu baris log aktivitas.
     *
     * @param string|User $actor  'auto' = resolve dari auth()->user() | 'sistem' = paksa
     *                            system actor | instance User = pelaku ditentukan pemanggil
     *                            (dipakai queue job, yang tidak punya sesi login).
     * @param array|null $properties Detail perubahan. Bentuknya:
     *                            ['changes' => [['label','before','after'], ...],
     *                             'items'   => [['label', 'changes' => [...]], ...]]
     */
    public static function record(
        string  $module,
        string  $action,
        string  $description,
        ?string $subjectType  = null,
        ?string $subjectId    = null,
        ?string $subjectLabel = null,
        string|User $actor    = 'auto',
        ?array  $properties   = null,
    ): void {
        try {
            $userId     = null;
            $actorLabel = 'sistem';
            $ip         = null;
            $ua         = null;

            if ($actor instanceof User) {
                $roleName   = $actor->roles->first()?->name ?? 'user';
                $userId     = $actor->id;
                $actorLabel = "{$actor->name} ({$roleName})";
            } elseif ($actor !== 'sistem') {
                $user       = auth()->user();
                $userId     = $user?->id;
                $roleName   = $user?->roles->first()?->name ?? 'user';
                $actorLabel = $user ? "{$user->name} ({$roleName})" : 'sistem';

                $request = app('request');
                if ($request && $request->hasSession()) {
                    $ip = $request->ip();
                    // 255 = lebar kolom. Sebelumnya 500, insert-nya gagal diam-diam
                    // (tertelan try/catch) untuk UA panjang seperti browser dalam-aplikasi.
                    $ua = mb_substr($request->userAgent() ?? '', 0, 255);
                }
            }

            static::create([
                'user_id'       => $userId,
                'actor_label'   => $actorLabel,
                'module'        => $module,
                'action'        => $action,
                'description'   => $description,
                'subject_type'  => $subjectType,
                'subject_id'    => $subjectId,
                'subject_label' => $subjectLabel,
                'ip_address'    => $ip,
                'user_agent'    => $ua,
                'properties'    => static::trimProperties($properties),
            ]);
        } catch (\Throwable $e) {
            Log::error('ActivityLog::record failed: ' . $e->getMessage());
        }
    }

    /** Potong daftar item yang kepanjangan, tandai kalau dipotong. */
    private static function trimProperties(?array $properties): ?array
    {
        if (empty($properties)) return null;

        $items = $properties['items'] ?? null;
        if (is_array($items)) {
            $properties['total'] = count($items);
            if (count($items) > self::MAX_ITEMS) {
                $properties['items']     = array_slice($items, 0, self::MAX_ITEMS);
                $properties['truncated'] = true;
            }
        }

        return $properties;
    }
}
