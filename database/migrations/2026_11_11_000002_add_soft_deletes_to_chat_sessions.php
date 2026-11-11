<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Supervisi chat: atasan melihat spam & sesi terhapus, menghapus (soft) dan memulihkan. */
    private const PERMISSIONS = ['chat-manage', 'chat-delete', 'chat-restore'];

    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->softDeletes();
            $table->foreignUlid('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
        });

        // Default hanya superadmin. Role lain diatur dari form Hak Akses.
        $superadmin = DB::table('roles')->where('name', 'superadmin')->value('id');
        foreach (self::PERMISSIONS as $name) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($superadmin) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => DB::table('permissions')->where('name', $name)->value('id'),
                    'role_id'       => $superadmin,
                ]);
            }
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropSoftDeletes();
        });
        DB::table('permissions')->whereIn('name', self::PERMISSIONS)->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
