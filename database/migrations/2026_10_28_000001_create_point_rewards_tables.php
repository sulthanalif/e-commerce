<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_rewards', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('points_cost');
            $table->unsignedInteger('stock')->nullable(); // null = tanpa batas
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::create('point_redemptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('point_reward_id')->nullable()->constrained('point_rewards')->nullOnDelete();
            $table->string('reward_name'); // salinan nama, supaya riwayat tetap terbaca kalau hadiah dihapus
            $table->unsignedInteger('points');
            $table->enum('status', ['pending', 'processing', 'completed', 'rejected'])->default('pending');
            $table->string('admin_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        // Permission baru langsung diberikan ke superadmin & admin, tanpa perlu menjalankan ulang seeder.
        DB::table('permissions')->insertOrIgnore([
            'name' => 'point-reward-page', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $permissionId = DB::table('permissions')->where('name', 'point-reward-page')->value('id');
        foreach (DB::table('roles')->whereIn('name', ['superadmin', 'admin'])->pluck('id') as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('point_redemptions');
        Schema::dropIfExists('point_rewards');
        DB::table('permissions')->where('name', 'point-reward-page')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
