<?php

namespace Tests\Feature;

use App\Jobs\ExtractProductSpecsJob;
use App\Models\AiSpecBatch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\AiProviderService;
use App\Services\AiToolsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiProductSpecsToolTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Category $category;
    private AiToolsService $tools;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['product-page', 'product-edit'] as $p) Permission::findOrCreate($p);
        Role::findOrCreate('admin')->syncPermissions(['product-page', 'product-edit']);
        StoreSetting::set('chat_ai_role_permissions', json_encode(['admin' => ['enabled' => true, 'can_read' => true, 'can_edit' => true]]));
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
        $this->category = Category::create(['name' => 'Uji', 'slug' => 'uji-' . uniqid(), 'is_active' => true]);
    }

    private function product(string $name, string $desc, array $specs = []): Product
    {
        return Product::create(['category_id' => $this->category->id, 'name' => $name, 'slug' => 's-' . uniqid(), 'is_active' => true, 'description' => $desc, 'specifications' => $specs]);
    }

    private function run_(string $tool, array $args = []): array
    {
        return $this->tools->execute($tool, $args, $this->admin);
    }

    public function test_full_flow_check_start_apply_revert(): void
    {
        $fresh = $this->product('SSD Baru', '<ul><li>Kapasitas 1TB</li><li>Read 7000 MB/s</li></ul>');
        $old   = $this->product('SSD Lama', '<ul><li>Kapasitas 2TB</li></ul>', ['Kapasitas' => '2 TB', 'Garansi' => '5 tahun']);
        $empty = $this->product('Kabel Polos', '<p>Kabel bagus untuk sehari-hari.</p>');

        $this->mock(AiProviderService::class)->shouldReceive('chat')->twice()->andReturnUsing(
            fn ($m) => ['text' => str_contains($m[0]['content'], 'SSD Baru') ? '{"Kapasitas":"1TB","Read":"7000 MB/s"}' : '{"Kapasitas":"2TB"}']
        );
        $this->tools = app(AiToolsService::class);
        $this->tools->useSelection([$fresh->id, $old->id, $empty->id]);

        // 1. cek: angka per kelompok, produk tanpa spek di mana pun ikut disebut
        $check = $this->run_('check_spec_selection')['result'];
        $this->assertSame(['jumlah' => 2, 'bisa_diproses' => 1], $check['belum_ada_spek']);
        $this->assertSame(['jumlah' => 1, 'bisa_diproses' => 1], $check['sudah_ada_spek']);
        $this->assertSame(['Kabel Polos'], $check['deskripsi_tanpa_spek']['produk_tanpa_spek_sama_sekali']['contoh']);

        // 2. mulai: minta konfirmasi dulu dengan rincian
        $args = ['batch_id' => $check['batch_id'], 'existing_mode' => 'replace'];
        $ask  = $this->run_('start_spec_batch', $args);
        $this->assertTrue($ask['requires_confirmation']);
        $this->assertStringContainsString('Total **2 produk**', $ask['confirmation_message']);

        $started = $this->run_('start_spec_batch', $args + ['_confirmed' => true])['result'];
        $this->assertSame('ready', $started['hasil']['status']);
        $this->assertSame(1, $started['hasil']['jumlah']['dilewati']);
        $this->assertEquals([], $fresh->fresh()->specifications); // belum disimpan

        // 3. simpan
        $this->assertTrue($this->run_('apply_spec_batch', ['batch_id' => $check['batch_id']])['requires_confirmation']);
        $this->run_('apply_spec_batch', ['batch_id' => $check['batch_id'], '_confirmed' => true]);
        $this->assertEquals(['Kapasitas' => '1TB', 'Read' => '7000 MB/s'], $fresh->fresh()->specifications);
        $this->assertEquals(['Garansi' => '5 tahun', 'Kapasitas' => '2TB'], $old->fresh()->specifications); // replace: nama sama diganti, lainnya tetap

        // CSV hanya untuk pemilik proses
        $this->actingAs($this->admin)->get(route('ai.spec-batch.csv', $check['batch_id']))->assertOk();
        $other = User::factory()->create();
        $other->assignRole('admin');
        $this->actingAs($other)->get(route('ai.spec-batch.csv', $check['batch_id']))->assertForbidden();

        // 4. kembalikan
        $this->run_('revert_spec_batch', ['batch_id' => $check['batch_id'], '_confirmed' => true]);
        $this->assertEquals([], $fresh->fresh()->specifications);
        $this->assertEquals(['Kapasitas' => '2 TB', 'Garansi' => '5 tahun'], $old->fresh()->specifications);
    }

    public function test_many_products_go_to_ai_queue_and_skip_mode_skips_existing(): void
    {
        Queue::fake();
        $ids = [];
        for ($i = 0; $i < 12; $i++) $ids[] = $this->product("VGA {$i}", '<ul><li>VRAM 8GB</li></ul>')->id;
        $ids[] = $this->product('VGA Lama', '<ul><li>VRAM 12GB</li></ul>', ['VRAM' => '12GB'])->id;

        $this->tools = app(AiToolsService::class);
        $this->tools->useSelection($ids);
        $batchId = $this->run_('check_spec_selection')['result']['batch_id'];
        $res = $this->run_('start_spec_batch', ['batch_id' => $batchId, 'existing_mode' => 'skip', '_confirmed' => true])['result'];

        $this->assertStringContainsString('12 produk masuk antrean', $res['message']);
        Queue::assertPushedOn('ai', ExtractProductSpecsJob::class);
        Queue::assertPushed(ExtractProductSpecsJob::class, 12);
        $this->assertSame('running', AiSpecBatch::find($batchId)->status);
    }

    public function test_job_marks_batch_ready_when_last_item_done(): void
    {
        $p = $this->product('RAM Uji', '<ul><li>16GB DDR5</li></ul>');
        $this->mock(AiProviderService::class)->shouldReceive('chat')->andReturn(['text' => '{}']);
        $this->tools = app(AiToolsService::class);
        $this->tools->useSelection([$p->id]);
        $batchId = $this->run_('check_spec_selection')['result']['batch_id'];
        AiSpecBatch::find($batchId)->update(['status' => 'running', 'existing_mode' => 'add']);

        (new ExtractProductSpecsJob(AiSpecBatch::find($batchId)->items()->first()->id))->handle(app(\App\Services\ProductSpecExtractor::class));

        $this->assertSame('ready', AiSpecBatch::find($batchId)->status);
        $this->assertSame('empty', AiSpecBatch::find($batchId)->items()->first()->status);
    }

    public function test_update_asks_confirmation_then_merges_specs(): void
    {
        $this->tools = app(AiToolsService::class);
        $p = $this->product('SSD Manual', 'x', ['Kapasitas' => '1 TB']);
        $args = ['items' => [['product_id' => $p->id, 'specs' => [['name' => 'Read Speed', 'value' => '7000 MB/s']]]]];

        $ask = $this->run_('update_product_specs', $args);
        $this->assertStringContainsString('Read Speed: 7000 MB/s', $ask['confirmation_message']);

        $this->run_('update_product_specs', $args + ['_confirmed' => true]);
        $this->assertEquals(['Kapasitas' => '1 TB', 'Read Speed' => '7000 MB/s'], $p->fresh()->specifications);
    }

    public function test_product_list_endpoint_needs_product_page_permission(): void
    {
        $this->product('Produk Daftar', 'x');
        $this->actingAs($this->admin)->getJson(route('ai.products'))->assertOk()->assertJsonFragment(['name' => 'Produk Daftar']);

        $this->admin->syncRoles([Role::findOrCreate('staf')]);
        $this->actingAs($this->admin->fresh())->getJson(route('ai.products'))->assertForbidden();
    }
}
