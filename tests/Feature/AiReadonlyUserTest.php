<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Membuat user MySQL sungguhan di server tes, lalu menghapusnya lagi. */
class AiReadonlyUserTest extends TestCase
{
    private string $username = 'ai_readonly_test';

    protected function tearDown(): void
    {
        DB::purge('ai_readonly');
        DB::statement("DROP USER IF EXISTS '{$this->username}'@'%'");
        parent::tearDown();
    }

    public function test_readonly_user_can_only_read_allowed_tables_and_columns(): void
    {
        Artisan::call('ai:readonly-user', ['--username' => $this->username]);
        preg_match('/DB_AI_READONLY_PASSWORD=(\w+)/', Artisan::output(), $m);

        config([
            'database.connections.ai_readonly.username' => $this->username,
            'database.connections.ai_readonly.password' => $m[1],
            'database.connections.ai_readonly.database' => DB::getDatabaseName(),
        ]);
        $ro = DB::connection('ai_readonly');

        $this->assertIsArray($ro->select('SELECT id, email FROM users LIMIT 1'));

        $columns = array_column($ro->select('SHOW COLUMNS FROM users'), 'Field');
        $this->assertContains('email', $columns);
        $this->assertNotContains('password', $columns);

        foreach ([
            'SELECT password FROM users',
            'SELECT * FROM store_settings',
            "UPDATE products SET name = 'x' WHERE 1 = 0",
        ] as $sql) {
            try {
                $ro->select($sql);
                $this->fail("Seharusnya ditolak: {$sql}");
            } catch (QueryException $e) {
                $this->assertStringContainsString('denied', $e->getMessage());
            }
        }
    }
}
