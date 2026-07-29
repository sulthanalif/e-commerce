<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PcBuilderCategory;
use App\Models\PcPackage;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\User;
use App\Services\PcPackageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PcBuilderCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string ...$permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function sku(string $categoryName, float $price = 1_000_000): ProductSku
    {
        $category = Category::firstOrCreate(
            ['name' => $categoryName],
            ['slug' => strtolower(str_replace([' ', '&'], ['-', ''], $categoryName)), 'is_active' => true],
        );
        $brand = Brand::firstOrCreate(['name' => 'TestBrand'], ['slug' => 'testbrand', 'is_active' => true]);
        $name  = $categoryName . ' ' . uniqid();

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

    /** Migration membuat tiga kategori bawaan, jadi instalasi baru langsung siap pakai. */
    public function test_migration_seeds_the_three_default_categories(): void
    {
        $this->assertSame(
            ['PC', 'PC AIO', 'PC Mini'],
            PcBuilderCategory::orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_admin_can_crud_a_builder_category(): void
    {
        $user = $this->admin(
            'pc-builder-category-page',
            'pc-builder-category-create',
            'pc-builder-category-edit',
            'pc-builder-category-delete',
        );

        $this->actingAs($user)
            ->post(route('master.pc-builder-categories.store'), [
                'name'        => 'PC Server',
                'description' => 'Rakitan rackmount.',
                'is_active'   => true,
            ])
            ->assertSessionHasNoErrors();

        $cat = PcBuilderCategory::where('name', 'PC Server')->firstOrFail();
        $this->assertSame('Rakitan rackmount.', $cat->description);

        $this->actingAs($user)
            ->put(route('master.pc-builder-categories.update', $cat->id), [
                'name'        => 'PC Server',
                'description' => 'Diperbarui.',
                'is_active'   => false,
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse((bool) $cat->fresh()->is_active);

        $this->actingAs($user)
            ->delete(route('master.pc-builder-categories.destroy', $cat->id))
            ->assertSessionHasNoErrors();

        $this->assertNull(PcBuilderCategory::find($cat->id));
    }

    /** Kategori yang masih dipakai paket tidak boleh hilang diam-diam. */
    public function test_category_still_used_by_a_package_cannot_be_deleted(): void
    {
        $category = PcBuilderCategory::where('name', 'PC')->firstOrFail();
        PcPackage::create([
            'builder_category_id' => $category->id,
            'name'                => 'Paket Uji',
            'type'                => 'gaming',
            'budget_tier'         => '5-10jt',
            'is_active'           => true,
            'enforce_compatibility' => false,
            'order'               => 0,
        ]);

        $this->actingAs($this->admin('pc-builder-category-delete'))
            ->delete(route('master.pc-builder-categories.destroy', $category->id));

        $this->assertNotNull(PcBuilderCategory::find($category->id), 'Kategori terpakai seharusnya tidak terhapus.');
    }

    public function test_package_requires_a_builder_category(): void
    {
        $gpu  = $this->sku('GPU');
        $user = $this->admin('pc-package-create');

        $payload = [
            'name'                  => 'Paket Tanpa Kategori',
            'code'                  => 'NOCAT1',
            'type'                  => 'gaming',
            'budget_tier'           => '5-10jt',
            'is_active'             => true,
            'enforce_compatibility' => false,
            'order'                 => 0,
            'items'                 => [
                ['component_slot' => 'gpu', 'product_sku_id' => $gpu->id, 'quantity' => 1],
            ],
        ];

        $this->actingAs($user)
            ->post(route('master.pc-packages.store'), $payload)
            ->assertSessionHasErrors('builder_category_id');

        $mini = PcBuilderCategory::where('name', 'PC Mini')->firstOrFail();

        $this->actingAs($user)
            ->post(route('master.pc-packages.store'), $payload + ['builder_category_id' => $mini->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $mini->id,
            PcPackage::where('code', 'NOCAT1')->value('builder_category_id'),
        );
    }

    /** Inti fiturnya: satu anchor bisa punya pasangan berbeda per kategori builder. */
    public function test_compatibility_rules_are_scoped_per_builder_category(): void
    {
        $pc   = PcBuilderCategory::where('name', 'PC')->firstOrFail();
        $mini = PcBuilderCategory::where('name', 'PC Mini')->firstOrFail();

        $mobo    = $this->sku('MOTHERBOARD');
        $bigCase = $this->sku('PC CASE');
        $smlCase = $this->sku('PC CASE');

        $user = $this->admin('pc-compatibility-create', 'pc-compatibility-edit');

        foreach ([[$pc, $bigCase], [$mini, $smlCase]] as [$category, $case]) {
            $this->actingAs($user)
                ->post(route('master.pc-compatibility.store'), [
                    'builder_category_id' => $category->id,
                    'anchor_id'           => $mobo->product_id,
                    'compatible_ids'      => [$case->product_id],
                ])
                ->assertSessionHasNoErrors();
        }

        $pairsIn = fn ($catId) => DB::table('product_compatibilities')
            ->where('builder_category_id', $catId)
            ->where('product_id', $mobo->product_id)
            ->where('is_primary', true)
            ->pluck('compatible_product_id')
            ->all();

        $this->assertSame([$bigCase->product_id], $pairsIn($pc->id));
        $this->assertSame([$smlCase->product_id], $pairsIn($mini->id), 'Aturan PC Mini tidak boleh menimpa aturan PC.');
    }

    /** Halaman publik: tab rakit = kategori builder, dan kompatibilitas ikut tab. */
    public function test_public_builder_page_serves_tabs_and_scopes_compatibility(): void
    {
        $pc   = PcBuilderCategory::where('name', 'PC')->firstOrFail();
        $mini = PcBuilderCategory::where('name', 'PC Mini')->firstOrFail();

        $mobo    = $this->sku('MOTHERBOARD');
        $bigCase = $this->sku('PC CASE');
        $smlCase = $this->sku('PC CASE');

        DB::table('product_compatibilities')->insert([
            ['builder_category_id' => $pc->id, 'product_id' => $mobo->product_id, 'compatible_product_id' => $bigCase->product_id, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()],
            ['builder_category_id' => $mini->id, 'product_id' => $mobo->product_id, 'compatible_product_id' => $smlCase->product_id, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $compatOf = function ($props) use ($mobo) {
            $row = collect($props['products'])->firstWhere('product_id', $mobo->product_id);

            return $row['compatible_product_ids'];
        };

        // Tanpa parameter: default ke kategori pertama (PC).
        $default = $this->get(route('pc-builder'))->assertOk()->viewData('page')['props'];
        $this->assertSame($pc->id, $default['activeBuilderCategoryId']);
        $this->assertSame(
            ['PC', 'PC Mini', 'PC AIO'],
            collect($default['builderCategories'])->pluck('name')->all(),
            'Tab harus urut sesuai dibuat, PC dulu.',
        );
        $this->assertSame([$bigCase->product_id], $compatOf($default));

        // Pindah tab PC Mini -> kompatibilitasnya ikut ganti.
        $onMini = $this->get(route('pc-builder', ['builder_category_id' => $mini->id]))
            ->assertOk()->viewData('page')['props'];
        $this->assertSame([$smlCase->product_id], $compatOf($onMini));
    }

    public function test_customer_build_records_its_builder_category(): void
    {
        $mini = PcBuilderCategory::where('name', 'PC Mini')->firstOrFail();
        $gpu  = $this->sku('GPU');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('pc-builds.store'), [
                'name'                => 'Rakitan Mini',
                'builder_category_id' => $mini->id,
                'items'               => [
                    ['component_slot' => 'gpu', 'product_sku_id' => $gpu->id, 'quantity' => 1],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $mini->id,
            PcPackage::where('user_id', $user->id)->value('builder_category_id'),
        );
    }

    /** productOptions() memfilter compatible_product_ids sesuai kategori builder. */
    public function test_product_options_only_expose_rules_of_the_requested_category(): void
    {
        $pc   = PcBuilderCategory::where('name', 'PC')->firstOrFail();
        $mini = PcBuilderCategory::where('name', 'PC Mini')->firstOrFail();

        $mobo    = $this->sku('MOTHERBOARD');
        $bigCase = $this->sku('PC CASE');
        $smlCase = $this->sku('PC CASE');

        DB::table('product_compatibilities')->insert([
            ['builder_category_id' => $pc->id, 'product_id' => $mobo->product_id, 'compatible_product_id' => $bigCase->product_id, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()],
            ['builder_category_id' => $mini->id, 'product_id' => $mobo->product_id, 'compatible_product_id' => $smlCase->product_id, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $service = app(PcPackageService::class);

        $idsFor = function (?string $catId) use ($service, $mobo) {
            $row = collect($service->productOptions(null, $catId))
                ->firstWhere('product_id', $mobo->product_id);

            return $row['compatible_product_ids'];
        };

        $this->assertSame([$bigCase->product_id], $idsFor($pc->id));
        $this->assertSame([$smlCase->product_id], $idsFor($mini->id));
        // null = gabungan semua kategori, dipakai halaman pelanggan.
        $this->assertCount(2, $idsFor(null));
    }
}
