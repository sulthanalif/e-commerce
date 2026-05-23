<?php

namespace App\Providers;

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

    public function boot(): void {}
}
