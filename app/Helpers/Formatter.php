<?php

namespace App\Helpers;

class Formatter
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function formatSlug(string $name): string
    {
        return strtolower(trim(preg_replace('/\s+/', '-', $name), '-'));
    }

    public function generateOrderNumber(): string
    {
        return 'ORD' . now()->format('Ymd') . strtoupper(substr(str_shuffle('1234567890ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 5));
    }
}
