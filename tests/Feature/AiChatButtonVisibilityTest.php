<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiChatButtonVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_button_hidden_for_roles_blocked_from_admin_routes(): void
    {
        // setelan di-memo static per proses; kosongkan supaya tidak terbawa dari tes lain
        (new \ReflectionProperty(\App\Http\Middleware\HandleInertiaRequests::class, 'cachedSettings'))->setValue(null, null);
        StoreSetting::set('chat_ai_enabled', '1');
        StoreSetting::set('chat_ai_role_permissions', json_encode([
            'admin' => ['enabled' => true], 'sales' => ['enabled' => true],
        ]));
        $share = fn (User $u) => (new \App\Http\Middleware\HandleInertiaRequests)
            ->share(tap(request(), fn ($r) => $r->setUserResolver(fn () => $u)))['aiChatEnabled']();

        foreach (['admin' => true, 'sales' => false] as $role => $visible) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
            $u = User::factory()->create();
            $u->assignRole($role);
            $this->assertSame($visible, $share($u), $role);
        }
    }
}
