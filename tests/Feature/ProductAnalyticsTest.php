<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductEvent;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductAnalyticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'laporan-products', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    }

    public function test_can_track_product_view_and_cart_event(): void
    {
        $category = Category::firstOrCreate(
            ['slug' => 'test-cat'],
            ['name' => 'Test Cat', 'is_active' => true]
        );

        $product = Product::firstOrCreate(
            ['slug' => 'test-product'],
            ['name' => 'Test Product', 'category_id' => $category->id, 'description' => 'Test description', 'is_active' => true]
        );

        $res = $this->postJson(route('analytics.track-product-event'), [
            'product_id' => $product->id,
            'event_type' => 'cart_add',
        ]);

        $res->assertOk();
        $res->assertJson(['success' => true]);

        $this->assertDatabaseHas('product_events', [
            'product_id' => $product->id,
            'event_type' => 'cart_add',
        ]);
    }

    public function test_authorized_user_can_access_product_analytics_page(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('laporan-products');

        $res = $this->actingAs($user)->get(route('reports.product-analytics'));
        $res->assertOk();
        $res->assertInertia(fn ($page) => $page
            ->component('reports/ProductAnalytics')
            ->has('products')
            ->has('summary')
            ->has('highlights')
            ->has('filters')
        );
    }

    public function test_can_export_product_analytics(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('laporan-products');

        $res = $this->actingAs($user)->get(route('reports.product-analytics.export', ['format' => 'csv']));
        $res->assertOk();
    }
}
