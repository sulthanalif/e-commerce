<?php

namespace App\Console\Commands;

use App\Services\AiToolsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateAiReadonlyUser extends Command
{
    protected $signature = 'ai:readonly-user
        {--username=ai_readonly : Nama user MySQL}
        {--host=% : Host asal koneksi user MySQL}
        {--print : Tampilkan SQL saja tanpa menjalankan}';

    protected $description = 'Buat (atau buat ulang) user MySQL khusus SELECT untuk query AI Chat, tanpa akses ke kolom rahasia.';

    public function handle(AiToolsService $tools): int
    {
        $db       = DB::getDatabaseName();
        $user     = "'{$this->option('username')}'@'{$this->option('host')}'";
        $password = bin2hex(random_bytes(24));

        $sql = [
            "DROP USER IF EXISTS {$user}",
            "CREATE USER {$user} IDENTIFIED BY '{$password}'",
        ];
        foreach (array_intersect($tools->readableTables(), Schema::getTableListing(schemaQualified: false)) as $table) {
            $columns = Schema::getColumnListing($table);
            $safe    = array_diff($columns, AiToolsService::SENSITIVE_COLUMNS);
            // tabel dengan kolom rahasia: izin per kolom, selain itu izin satu tabel
            $what    = count($safe) === count($columns) ? 'SELECT' : 'SELECT (`' . implode('`, `', $safe) . '`)';
            $sql[]   = "GRANT {$what} ON `{$db}`.`{$table}` TO {$user}";
        }

        if ($this->option('print')) {
            $this->line(implode(";\n", $sql) . ';');
        } else {
            try {
                foreach ($sql as $statement) {
                    DB::statement($statement);
                }
            } catch (\Throwable $e) {
                $this->error('Gagal membuat user (butuh hak CREATE USER & GRANT): ' . $e->getMessage());
                $this->line('Jalankan SQL ini sebagai root, lalu isi .env seperti di bawah:');
                $this->line(implode(";\n", $sql) . ';');
                $this->newLine();
                $this->line("DB_AI_READONLY_USERNAME={$this->option('username')}");
                $this->line("DB_AI_READONLY_PASSWORD={$password}");
                return self::FAILURE;
            }
            $this->info('User read-only dibuat dengan ' . (count($sql) - 2) . ' grant tabel.');
        }

        $this->newLine();
        $this->line('Tambahkan ke .env lalu jalankan php artisan config:clear:');
        $this->line("DB_AI_READONLY_USERNAME={$this->option('username')}");
        $this->line("DB_AI_READONLY_PASSWORD={$password}");

        return self::SUCCESS;
    }
}
