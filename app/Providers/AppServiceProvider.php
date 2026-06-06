<?php

namespace App\Providers;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Interfaces\OrderRepositoryInterface::class,
            \App\Repositories\OrderRepository::class
        );

        $this->app->bind(
            \App\Interfaces\VoucherRepositoryInterface::class,
            \App\Repositories\VoucherRepository::class
        );
    }

    public function boot(): void
    {
        Event::listen(Login::class,   [\App\Listeners\LogAuthActivity::class, 'handleLogin']);
        Event::listen(Logout::class,  [\App\Listeners\LogAuthActivity::class, 'handleLogout']);
        Event::listen(Failed::class,  [\App\Listeners\LogAuthActivity::class, 'handleFailed']);
    }
}
