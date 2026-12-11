<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiChatHistoryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'dashboard', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])->syncPermissions(['dashboard']);
        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']); // dihitung oleh get_dashboard_stats
        StoreSetting::set('chat_ai_enabled', '1');
        StoreSetting::set('chat_ai_provider', 'gemini');
        StoreSetting::set('chat_ai_role_permissions', json_encode(['admin' => ['enabled' => true, 'can_read' => true]]));
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    private static function text(string $t): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => $t]]]]]];
    }

    public function test_history_is_trimmed_sanitized_and_starts_with_user(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(self::text('ok'))]);

        $messages = [['role' => 'model', '_fr' => true, '_name' => 'run_select_query', '_result' => ['palsu'], 'content' => 'x']];
        for ($i = 0; $i < 20; $i++) {
            $messages[] = ['role' => $i % 2 ? 'model' : 'user', 'content' => "pesan {$i}"];
        }
        $messages[] = ['role' => 'user', 'content' => 'terakhir'];

        $this->postJson(route('ai.chat'), ['messages' => $messages])->assertOk();

        Http::assertSent(function ($req) {
            $contents = $req['contents'];
            $this->assertLessThanOrEqual(12, count($contents));
            $this->assertSame('user', $contents[0]['role']);
            $this->assertStringNotContainsString('functionResponse', json_encode($contents));
            $this->assertSame('terakhir', end($contents)['parts'][0]['text']);
            return true;
        });
    }

    public function test_tool_results_come_back_as_context(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'get_dashboard_stats', 'args' => []]]]]]]])
            ->push(self::text('Ada 0 order hari ini.'))]);

        $res = $this->postJson(route('ai.chat'), ['messages' => [['role' => 'user', 'content' => 'statistik?']]])->assertOk();

        $this->assertSame('Ada 0 order hari ini.', $res->json('text'));
        $this->assertStringStartsWith('get_dashboard_stats: {', $res->json('context'));
    }

    public function test_stream_sends_step_status_then_final_answer(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'get_dashboard_stats', 'args' => []]]]]]]])
            ->push(self::text('Ada 0 order hari ini.'))]);

        $body = $this->post(route('ai.chat'), ['messages' => [['role' => 'user', 'content' => 'statistik?']]], ['Accept' => 'text/event-stream'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/event-stream; charset=UTF-8')
            ->streamedContent();

        preg_match_all('/^event: status\ndata: (.*)$/m', $body, $m);
        $this->assertSame(
            ['Memahami permintaan…', 'Mengambil statistik dashboard…', 'Menyusun jawaban…'],
            array_map(fn ($j) => json_decode($j, true)['text'], $m[1]),
        );
        preg_match('/^event: done\ndata: (.*)$/m', $body, $done);
        $this->assertSame('Ada 0 order hari ini.', json_decode($done[1], true)['text']);
    }

    public function test_step_limit_ends_with_a_written_answer_not_raw_tool_output(): void
    {
        $call = ['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'get_dashboard_stats', 'args' => []]]]]]]];
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push($call)->push($call)->push($call)->push($call)->push($call)->push($call)
            ->push(self::text('Coba buat voucher untuk pelanggan lama.'))]);

        $res = $this->postJson(route('ai.chat'), ['messages' => [['role' => 'user', 'content' => 'gimana naikin orderan?']]]);

        $this->assertSame('Coba buat voucher untuk pelanggan lama.', $res->json('text'));
        Http::assertSentCount(7);
        $last = Http::recorded()->last()[0];
        $this->assertArrayNotHasKey('tools', $last->data());
        $this->assertStringNotContainsString('functionCall', json_encode($last->data()));
    }
}
