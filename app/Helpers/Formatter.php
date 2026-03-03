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
}
