<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Default store settings
        $defaults = [
            ['key' => 'store_name',         'value' => 'Jaya PC Jakarta'],
            ['key' => 'store_phone',        'value' => '081280097479'],
            ['key' => 'store_email',        'value' => 'info@jayapc.com'],
            ['key' => 'store_address',      'value' => 'Jl. Raya Jakarta No. 1, Jakarta'],
            ['key' => 'store_province',     'value' => 'DKI Jakarta'],
            ['key' => 'store_city',         'value' => 'Jakarta Pusat'],
            ['key' => 'store_postal_code',  'value' => '10110'],
            ['key' => 'shipper_origin_area_id', 'value' => null],
            ['key' => 'bank_accounts',      'value' => json_encode([
                ['bank' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'PT Jaya PC Indonesia'],
                ['bank' => 'Mandiri', 'account_number' => '0987654321', 'account_name' => 'PT Jaya PC Indonesia'],
            ])],
        ];

        foreach ($defaults as $setting) {
            \DB::table('store_settings')->insert(array_merge($setting, [
                'id'         => (string) Str::ulid(),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
