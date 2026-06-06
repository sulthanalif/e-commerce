<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class LogAuthActivity
{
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
        $request    = app('request');
        $ip         = $request->ip();
        $email      = $event->credentials['email'] ?? 'unknown';
        $actorLabel = "guest ({$ip})";

        ActivityLog::create([
            'user_id'     => null,
            'actor_label' => $actorLabel,
            'module'      => 'auth',
            'action'      => 'login_failed',
            'description' => "Percobaan login gagal untuk email: {$email}",
            'ip_address'  => $ip,
            'user_agent'  => substr($request->userAgent() ?? '', 0, 500),
        ]);
    }
}
