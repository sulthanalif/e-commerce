<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $defaults = [
            ['key' => 'clipper_rate_per_thousand', 'value' => '5000'],
            ['key' => 'clipper_min_views',          'value' => '1000'],
            ['key' => 'clipper_youtube_api_key',    'value' => null],
            ['key' => 'clipper_safe_browsing_key',  'value' => null],
        ];

        foreach ($defaults as $setting) {
            \DB::table('store_settings')->insertOrIgnore(array_merge($setting, [
                'id'         => (string) Str::ulid(),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        \DB::table('store_settings')->whereIn('key', [
            'clipper_rate_per_thousand',
            'clipper_min_views',
            'clipper_youtube_api_key',
            'clipper_safe_browsing_key',
        ])->delete();
    }
};
