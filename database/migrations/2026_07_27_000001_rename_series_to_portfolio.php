<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sisa rename dari fitur "Series" lama ke "Portfolio": nama tabel dan
     * permission. Permission di-UPDATE (bukan hapus-buat) supaya baris di
     * `role_has_permissions` / `model_has_permissions` ikut terbawa.
     */
    private const RENAMES = [
        'landingpage-series-page' => 'landingpage-portfolio-page',
        'landingpage-series-edit' => 'landingpage-portfolio-edit',
    ];

    /** Tidak ada lagi create/delete — Portfolio sekarang singleton (index + update). */
    private const DROPPED = [
        'landingpage-series-create',
        'landingpage-series-delete',
    ];

    public function up(): void
    {
        Schema::rename('series', 'portfolios');

        // Halaman mengikuti tema terang jp-* seperti Shop/Blog — warna per-entry
        // tidak lagi dipakai sejak Portfolio jadi satu halaman.
        Schema::table('portfolios', fn (Blueprint $t) => $t->dropColumn('theme_color'));

        foreach (self::RENAMES as $from => $to) {
            DB::table('permissions')->where('name', $from)->update(['name' => $to]);
        }

        $this->dropPermissions(self::DROPPED);
        $this->forgetPermissionCache();
    }

    public function down(): void
    {
        Schema::table('portfolios', fn (Blueprint $t) => $t->string('theme_color')->default('#2563eb'));

        Schema::rename('portfolios', 'series');

        foreach (self::RENAMES as $from => $to) {
            DB::table('permissions')->where('name', $to)->update(['name' => $from]);
        }

        foreach (self::DROPPED as $name) {
            DB::table('permissions')->insertOrIgnore([
                'name'       => $name,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->forgetPermissionCache();
    }

    private function dropPermissions(array $names): void
    {
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }

        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    private function forgetPermissionCache(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
