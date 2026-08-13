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
    ];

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
     */
    public static function record(
        string  $module,
        string  $action,
        string  $description,
        ?string $subjectType  = null,
        ?string $subjectId    = null,
        ?string $subjectLabel = null,
        string|User $actor    = 'auto',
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
                    $ua = substr($request->userAgent() ?? '', 0, 500);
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
            ]);
        } catch (\Throwable $e) {
            Log::error('ActivityLog::record failed: ' . $e->getMessage());
        }
    }
}
