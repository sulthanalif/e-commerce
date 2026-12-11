<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use App\Services\AiToolsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiToolsGuardTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['dashboard', 'order-page', 'user-page', 'user-edit', 'user-delete'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])
            ->syncPermissions(['dashboard', 'order-page', 'user-page', 'user-edit', 'user-delete']);

        StoreSetting::set('chat_ai_role_permissions', json_encode([
            'admin' => ['enabled' => true, 'can_read' => true, 'can_edit' => true, 'can_delete' => true],
        ]));

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    private function run_(string $tool, array $args): mixed
    {
        return app(AiToolsService::class)->execute($tool, $args + ['_confirmed' => true], $this->admin)['result'];
    }

    public function test_select_query_blocks_hidden_tables_and_secret_columns(): void
    {
        $bypasses = [
            'SELECT s.* FROM orders o, store_settings s',
            'SELECT * FROM (store_settings)',
            'SELECT * FROM orders STRAIGHT_JOIN store_settings',
            'SELECT password AS p FROM users',
        ];
        foreach ($bypasses as $sql) {
            $this->assertArrayHasKey('error', $this->run_('run_select_query', ['query' => $sql]), $sql);
        }

        $rows = $this->run_('run_select_query', ['query' => 'SELECT * FROM users'])['rows'];
        $this->assertNotEmpty($rows);
        $this->assertArrayNotHasKey('password', $rows[0]);
        $this->assertArrayHasKey('email', $rows[0]);
    }

    public function test_admin_cannot_touch_superadmin_or_self(): void
    {
        $super = User::factory()->create();
        $super->assignRole('superadmin');

        $this->assertArrayHasKey('error', $this->run_('update_user_role', ['user_id' => $super->id, 'new_role' => 'user']));
        $this->assertArrayHasKey('error', $this->run_('delete_user', ['user_id' => $super->id]));
        $this->assertArrayHasKey('error', $this->run_('delete_user', ['user_id' => $this->admin->id]));
        $this->assertTrue($super->fresh()->hasRole('superadmin'));
    }
}
