<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // Null saat akun dihapus: riwayat chat tetap tersimpan, nama disalin ke customer_name.
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('status', 10)->default('open'); // ChatSession::STATUS_*
            $table->timestamp('last_message_at')->nullable();
            $table->boolean('awaiting_reply')->default(false); // pesan terakhir dari pelanggan
            // Counter, bukan COUNT(*): badge dibaca tiap pindah halaman, jadi harus satu lookup.
            $table->unsignedSmallInteger('user_unread')->default(0);
            $table->unsignedSmallInteger('admin_unread')->default(0);
            // ID pesan terakhir yang sudah dibaca admin, untuk tanda "Dibaca" di sisi pelanggan.
            $table->ulid('admin_last_read_id')->nullable();
            $table->foreignUlid('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'last_message_at']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->ulid('id')->primary(); // ULID terurut waktu, dipakai sebagai cursor polling
            $table->foreignUlid('chat_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name');
            $table->boolean('is_admin')->default(false);
            $table->text('body');
            // Salinan kartu produk/pesanan saat dikirim, supaya tetap terbaca walau datanya berubah.
            $table->json('ref')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['chat_session_id', 'id']);
        });

        DB::table('permissions')->insertOrIgnore([
            'name' => 'chat-page', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $permissionId = DB::table('permissions')->where('name', 'chat-page')->value('id');
        foreach (DB::table('roles')->whereIn('name', ['superadmin', 'admin', 'sales'])->pluck('id') as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');
        DB::table('permissions')->where('name', 'chat-page')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
