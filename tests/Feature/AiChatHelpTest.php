<?php

namespace Tests\Feature;

use App\Http\Controllers\AiChatController;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\AiToolsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiChatHelpTest extends TestCase
{
    use DatabaseTransactions;

    public function test_help_answers_without_ai_and_only_lists_allowed_tools(): void
    {
        Http::fake();
        foreach (['dashboard', 'order-page', 'product-delete'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])->syncPermissions(['dashboard', 'order-page', 'product-delete']);
        StoreSetting::set('chat_ai_enabled', '1');
        StoreSetting::set('chat_ai_role_permissions', json_encode([
            'admin' => ['enabled' => true, 'can_read' => true, 'can_delete' => false],
        ]));
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $text = $this->actingAs($admin)
            ->postJson(route('ai.chat'), ['messages' => [['role' => 'user', 'content' => '  Bantuan ']]])
            ->assertOk()
            ->json('text');

        $this->assertStringContainsString('Statistik dashboard', $text);
        $this->assertStringContainsString('Cari dan filter order', $text);
        $this->assertStringNotContainsString('Hapus produk', $text); // can_delete mati
        Http::assertNothingSent();
    }

    public function test_every_help_entry_is_a_real_tool(): void
    {
        $help = (new \ReflectionClassConstant(AiChatController::class, 'HELP'))->getValue();
        $registry = (new \ReflectionProperty(AiToolsService::class, 'toolRegistry'))->getValue(app(AiToolsService::class));

        $this->assertSame([], array_diff(array_keys($help), array_keys($registry)));
        $commandTools = array_column((new \ReflectionClassConstant(AiChatController::class, 'COMMANDS'))->getValue(), 0);
        $this->assertSame([], array_diff($commandTools, array_keys($registry)));
    }

    public function test_slash_commands_are_filtered_and_expanded(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'ok']]]]],
        ])]);
        foreach (['dashboard', 'laporan-sales', 'blog-post-create'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])->syncPermissions(['dashboard', 'laporan-sales']);
        StoreSetting::set('chat_ai_enabled', '1');
        StoreSetting::set('chat_ai_provider', 'gemini');
        StoreSetting::set('chat_ai_role_permissions', json_encode([
            'admin' => ['enabled' => true, 'can_read' => true, 'can_analyze' => true],
        ]));
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
        $say = fn (string $t) => $this->postJson(route('ai.chat'), ['messages' => [['role' => 'user', 'content' => $t]]])->json('text');

        $names = array_column($this->getJson(route('ai.commands'))->assertOk()->json(), 'name');
        $this->assertContains('penjualan', $names);
        $this->assertNotContains('blog', $names); // tidak punya blog-post-create

        $this->assertStringContainsString('tidak dikenal', $say('/ngawur'));
        $this->assertStringContainsString('tidak tersedia', $say('/blog PC gaming'));
        Http::assertNothingSent();

        $say('/penjualan minggu ini');
        Http::assertSent(fn ($req) => str_contains(json_encode($req->data()), 'Analisis penjualan minggu ini.'));
    }
}
