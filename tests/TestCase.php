<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Config yang di-cache membuat env di phpunit.xml diabaikan, sehingga RefreshDatabase
     * mengosongkan database lokal. Dicek di sini karena trait database baru jalan sesudahnya.
     */
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = $app['config']->get('database.connections.' . $app['config']->get('database.default') . '.database');

        if ($database !== 'e_commerce_test') {
            fwrite(STDERR, "\nTest dihentikan: database aktif \"{$database}\", bukan \"e_commerce_test\". Jalankan `php artisan config:clear` lalu ulangi.\n");
            exit(1);
        }

        return $app;
    }
}
