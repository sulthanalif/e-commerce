<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('type', 20)->default('page');       // Page::TYPE_*
            $table->string('redirect_to')->nullable();
            $table->unsignedSmallInteger('redirect_code')->default(302);
            $table->json('blocks')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('layout', 20)->default('landing');  // Page::LAYOUT_*
            $table->string('status', 20)->default('draft');    // Page::STATUS_*
            $table->timestamps();
        });

        // Permission baru langsung diberikan ke superadmin & admin, tanpa perlu menjalankan ulang seeder.
        DB::table('permissions')->insertOrIgnore([
            'name' => 'page-builder-page', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $permissionId = DB::table('permissions')->where('name', 'page-builder-page')->value('id');
        foreach (DB::table('roles')->whereIn('name', ['superadmin', 'admin'])->pluck('id') as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
        DB::table('permissions')->where('name', 'page-builder-page')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
