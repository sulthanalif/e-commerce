<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PcPackage;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\User;
use App\Services\PcPackageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PcPackageMultiSlotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Budget tier & kebutuhan sekarang data, dan validasi paket memeriksanya —
        // sama seperti aplikasi sebenarnya yang selalu menyeed master ini.
        $this->seed(\Database\Seeders\PcOptionSeeder::class);
    }

    private function sku(string $categoryName, float $price): ProductSku
    {
        $category = Category::firstOrCreate(
            ['name' => $categoryName],
            ['slug' => strtolower(str_replace(' ', '-', $categoryName)), 'is_active' => true],
        );
        $brand = Brand::firstOrCreate(
            ['name' => 'TestBrand'],
            ['slug' => 'testbrand', 'is_active' => true],
        );

        $name = $categoryName . ' ' . uniqid();

        $product = Product::create([
            'name'        => $name,
            'slug'        => strtolower(str_replace(' ', '-', $name)),
            'description' => 'Komponen uji.',
            'category_id' => $category->id,
            'brand_id'    => $brand->id,
            'is_active'   => true,
        ]);

        return ProductSku::create([
            'product_id' => $product->id,
            'sku_code'   => strtoupper(uniqid('SKU')),
            'price'      => $price,
            'stock'      => 10,
            'weight'     => 1000,
        ]);
    }

    public function test_slot_can_hold_several_components_each_with_its_own_quantity(): void
    {
        $service = app(PcPackageService::class);

        $ssd = $this->sku('STORAGE', 1_000_000);
        $hdd = $this->sku('STORAGE', 500_000);
        $ram = $this->sku('RAM', 750_000);

        $package = $service->create([
            'name'                  => 'Build Multi Storage',
            'code'                  => 'MULTI01',
            'type'                  => 'gaming',
            'budget_tier'           => '3-5jt',
            'is_active'             => true,
            'enforce_compatibility' => false,
            'order'                 => 0,
            'items'                 => [
                ['component_slot' => 'ssd', 'product_sku_id' => $ssd->id, 'quantity' => 1],
                ['component_slot' => 'ssd', 'product_sku_id' => $hdd->id, 'quantity' => 2],
                ['component_slot' => 'ram', 'product_sku_id' => $ram->id, 'quantity' => 2],
            ],
        ]);

        $formatted = $service->formatForBuilder(
            PcPackage::whereKey($package->id)->with('items.sku.product.images', 'items.sku.product.brand', 'items.sku.discountItems')->get()
        )[0];

        $this->assertCount(2, $formatted['components']['ssd'], 'Slot storage harus memuat dua komponen berbeda.');
        $this->assertCount(1, $formatted['components']['ram']);
        $this->assertSame(2, $formatted['components']['ram'][0]['qty']);

        // 1.000.000 + (500.000 x 2) + (750.000 x 2) = 3.500.000
        $this->assertEquals(3_500_000, $formatted['total_price'], 'Total harus mengalikan harga dengan qty.');
    }

    /** Build pelanggan: tidak ada slot wajib juga, cuma minimal satu komponen. */
    public function test_custom_build_accepts_partial_build_but_not_an_empty_one(): void
    {
        $gpu  = $this->sku('GPU', 4_000_000);
        $user = User::factory()->create();

        // Tanpa CPU/RAM/Storage — harus lolos.
        $this->actingAs($user)
            ->post(route('pc-builds.store'), [
                'name'  => 'Rakitan Parsial',
                'items' => [
                    ['component_slot' => 'gpu', 'product_sku_id' => $gpu->id, 'quantity' => 2],
                ],
            ])
            ->assertSessionHasNoErrors();

        $build = PcPackage::where('user_id', $user->id)->with('items')->firstOrFail();
        $this->assertSame(2, (int) $build->items->first()->quantity);

        $this->actingAs($user)
            ->post(route('pc-builds.store'), ['name' => 'Rakitan Kosong', 'items' => []])
            ->assertSessionHasErrors('items');
    }

    /** Paket admin: tidak ada slot wajib, dan slot non-multi pun boleh qty > 1. */
    public function test_admin_package_accepts_any_slot_combination_with_quantity(): void
    {
        $gpu = $this->sku('GPU', 4_000_000);

        $user = User::factory()->create();
        $user->givePermissionTo(
            Permission::firstOrCreate(['name' => 'pc-package-create', 'guard_name' => 'web']),
        );

        // Cuma GPU — tanpa CPU/RAM/Storage, dan 2 unit di slot non-multi.
        $response = $this->actingAs($user)->post(route('master.pc-packages.store'), [
            'builder_category_id'   => \App\Models\PcBuilderCategory::where('name', 'PC')->value('id'),
            'name'                  => 'Paket Upgrade GPU',
            'code'                  => 'UPGPU1',
            'type'                  => 'gaming',
            'budget_tier'           => '5-10jt',
            'is_active'             => true,
            'enforce_compatibility' => false,
            'order'                 => 0,
            'items'                 => [
                ['component_slot' => 'gpu', 'product_sku_id' => $gpu->id, 'quantity' => 2],
            ],
        ]);

        $response->assertRedirect(route('master.pc-packages.index'));
        $response->assertSessionHasNoErrors();

        $package = PcPackage::where('code', 'UPGPU1')->with('items')->firstOrFail();

        $this->assertCount(1, $package->items);
        $this->assertSame('gpu', $package->items->first()->component_slot);
        $this->assertSame(2, (int) $package->items->first()->quantity);
    }

    public function test_admin_package_rejects_empty_component_list(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(
            Permission::firstOrCreate(['name' => 'pc-package-create', 'guard_name' => 'web']),
        );

        $response = $this->actingAs($user)->post(route('master.pc-packages.store'), [
            'builder_category_id'   => \App\Models\PcBuilderCategory::where('name', 'PC')->value('id'),
            'name'                  => 'Paket Kosong',
            'code'                  => 'KOSONG1',
            'type'                  => 'gaming',
            'budget_tier'           => '5-10jt',
            'is_active'             => true,
            'enforce_compatibility' => false,
            'order'                 => 0,
            'items'                 => [],
        ]);

        $response->assertSessionHasErrors('items');
    }
}
