<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            // Hash SHA-256 dari cookie tamu. user_id null saja tidak cukup: akun yang dihapus juga null.
            $table->char('guest_token_hash', 64)->nullable()->after('user_id');
            $table->string('guest_ip', 45)->nullable()->after('guest_token_hash');

            $table->index(['guest_token_hash', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropIndex(['guest_token_hash', 'status']);
            $table->dropColumn(['guest_token_hash', 'guest_ip']);
        });
    }
};
