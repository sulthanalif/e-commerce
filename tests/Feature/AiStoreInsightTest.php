<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductEvent;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\AiToolsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiStoreInsightTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function tool(string $method, array $args = []): array
    {
        return (new \ReflectionMethod(AiToolsService::class, $method))->invoke(app(AiToolsService::class), $args);
    }

    private function order(string $createdAt, int $total, string $status = 'completed'): void
    {
        $o = Order::create([
            'order_number' => 'AI-' . uniqid(), 'status' => $status, 'grand_total' => $total,
            'total_product_price' => $total, 'shipping_cost' => 0, 'tax_amount' => 0, 'service_fee' => 0,
            'payment_method' => 'transfer', 'receiver_name' => 'T', 'receiver_phone' => '0811', 'shipping_address' => 'Jl. T',
        ]);
        $o->items()->create(['quantity' => 1, 'price_at_purchase' => $total, 'product_name' => 'Produk Uji AI', 'sku_code' => 'AI-SKU']);
        $o->forceFill(['created_at' => $createdAt])->saveQuietly();
    }

    public function test_sales_compares_with_same_window_last_month(): void
    {
        Carbon::setTestNow('2026-12-15 12:00:00');
        $before = $this->tool('analyzeSales', ['period' => 'month']);

        $this->order('2026-12-10 10:00:00', 2_000_000);
        $this->order('2026-11-10 10:00:00', 1_000_000);
        $this->order('2026-11-20 10:00:00', 9_000_000); // lewat tanggal 15: bukan periode pembanding
        $this->order('2026-12-11 10:00:00', 5_000_000, 'cancelled');

        $after = $this->tool('analyzeSales', ['period' => 'month']);

        $this->assertEquals(2_000_000, $after['total_revenue'] - $before['total_revenue']);
        $this->assertEquals(1_000_000, $after['previous_period']['revenue'] - $before['previous_period']['revenue']);
        $this->assertContains('Produk Uji AI', array_column($after['top_products'], 'name'));
    }

    public function test_funnel_finds_products_viewed_but_not_sold(): void
    {
        $category = Category::create(['name' => 'Uji', 'slug' => 'uji-' . uniqid(), 'is_active' => true]);
        $product  = Product::create(['category_id' => $category->id, 'name' => 'Monitor Sepi Pembeli', 'slug' => 'm-' . uniqid(), 'description' => 'x', 'is_active' => true]);
        for ($i = 0; $i < 40; $i++) {
            ProductEvent::create(['product_id' => $product->id, 'event_type' => $i < 37 ? 'view' : 'cart_add', 'session_id' => "s{$i}"]);
        }

        $f = $this->tool('analyzeFunnel', ['days' => 30]);

        $this->assertContains('Monitor Sepi Pembeli', array_column($f['viewed_not_sold'], 'name'));
        $this->assertContains('Monitor Sepi Pembeli', array_column($f['carted_not_sold'], 'name'));
    }

    public function test_prompt_contains_date_and_snapshot_filtered_by_permission(): void
    {
        Cache::forget('ai_store_snapshot');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]])]);
        foreach (['dashboard', 'order-page', 'laporan-sales'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])->syncPermissions(['dashboard', 'order-page']);
        StoreSetting::set('chat_ai_enabled', '1');
        StoreSetting::set('chat_ai_provider', 'gemini');
        StoreSetting::set('chat_ai_role_permissions', json_encode(['admin' => ['enabled' => true, 'can_read' => true]]));
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->postJson(route('ai.chat'), ['messages' => [['role' => 'user', 'content' => 'halo']]])->assertOk();

        Http::assertSent(function ($req) {
            $prompt = $req['system_instruction']['parts'][0]['text'];
            $this->assertStringContainsString('Waktu sekarang: ', $prompt);
            $this->assertStringContainsString('Order perlu tindakan', $prompt);
            $this->assertStringNotContainsString('Penjualan bulan ini', $prompt); // tidak punya laporan-sales
            return true;
        });
    }
}
