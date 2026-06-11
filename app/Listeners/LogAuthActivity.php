<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Models\IpBlacklist;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class LogAuthActivity
{
    private const MAX_ATTEMPTS  = 10;
    private const WINDOW_MINUTES = 30;
    private const BLOCK_HOURS    = 1;

    public function handleLogin(Login $event): void
    {
        $user     = $event->user;
        $roleName = $user->roles->first()?->name ?? 'user';

        ActivityLog::record(
            module: 'auth',
            action: 'login',
            description: "Login berhasil sebagai {$roleName}",
        );
    }

    public function handleLogout(Logout $event): void
    {
        ActivityLog::record(
            module: 'auth',
            action: 'logout',
            description: 'Logout dari sistem',
        );
    }

    public function handleFailed(Failed $event): void
    {
        $request = app('request');
        $ip      = $request->ip();
        $email   = $event->credentials['email'] ?? 'unknown';

        ActivityLog::create([
            'user_id'     => null,
            'actor_label' => "guest ({$ip})",
            'module'      => 'auth',
            'action'      => 'login_failed',
            'description' => "Percobaan login gagal untuk email: {$email}",
            'ip_address'  => $ip,
            'user_agent'  => substr($request->userAgent() ?? '', 0, 500),
        ]);

        $this->maybeAutoBlock($ip, $email);
    }

    private function maybeAutoBlock(string $ip, string $email): void
    {
        // Sudah diblokir aktif → skip
        if (IpBlacklist::isBlocked($ip)) {
            return;
        }

        $recentFails = ActivityLog::where('ip_address', $ip)
            ->where('module', 'auth')
            ->where('action', 'login_failed')
            ->where('created_at', '>=', now()->subMinutes(self::WINDOW_MINUTES))
            ->count();

        if ($recentFails < self::MAX_ATTEMPTS) {
            return;
        }

        $blockedUntil = now()->addHours(self::BLOCK_HOURS);

        IpBlacklist::create([
            'ip_address'    => $ip,
            'reason'        => "Auto-block: {$recentFails}x gagal login dalam " . self::WINDOW_MINUTES . " menit (email terakhir: {$email})",
            'type'          => 'temporary',
            'blocked_until' => $blockedUntil,
            'is_active'     => true,
            'created_by'    => null,
        ]);

        ActivityLog::create([
            'user_id'      => null,
            'actor_label'  => 'sistem',
            'module'       => 'security',
            'action'       => 'ip_auto_blocked',
            'description'  => "IP {$ip} otomatis diblokir selama " . self::BLOCK_HOURS . " jam setelah {$recentFails}x gagal login",
            'ip_address'   => $ip,
            'user_agent'   => null,
        ]);
    }
}
