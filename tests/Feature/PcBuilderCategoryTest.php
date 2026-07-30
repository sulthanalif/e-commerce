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

    protected function setUp(): void
    {
        parent::setUp();
        // Budget tier & kebutuhan sekarang data, dan validasi paket memeriksanya —
        // sama seperti aplikasi sebenarnya yang selalu menyeed master ini.
        $this->seed(\Database\Seeders\PcOptionSeeder::class);
    }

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

    // ── Komponen per kategori builder ─────────────────────────────────────

    /**
     * Di database uji, tabel `categories` masih kosong saat migration jalan, jadi
     * backfill tidak menemukan kategori produk apa pun dan tidak menulis baris.
     * Perilaku itu disengaja — instalasi baru langsung jatuh ke 8 slot lama.
     * (Backfill pada database berisi diverifikasi manual: 3 kategori x 8 slot.)
     */
    public function test_category_without_components_uses_legacy_slots(): void
    {
        $pc = PcBuilderCategory::where('name', 'PC')->firstOrFail();

        $this->assertCount(0, $pc->components);
        $this->assertSame(
            array_keys(PcPackage::SLOT_CATEGORIES),
            collect($pc->slotDefs())->pluck('key')->all(),
        );
    }

    public function test_admin_can_replace_the_component_set_of_a_category(): void
    {
        $user = $this->admin('pc-builder-category-page', 'pc-builder-category-edit');
        $aio  = PcBuilderCategory::where('name', 'PC AIO')->firstOrFail();

        $cpu     = Category::firstOrCreate(['name' => 'CPU'], ['slug' => 'cpu', 'is_active' => true]);
        $ram     = Category::firstOrCreate(['name' => 'RAM'], ['slug' => 'ram', 'is_active' => true]);
        $monitor = Category::firstOrCreate(['name' => 'MONITOR'], ['slug' => 'monitor', 'is_active' => true]);

        $this->actingAs($user)
            ->put(route('master.pc-builder-categories.update', $aio->id), [
                'name'       => 'PC AIO',
                'is_active'  => true,
                'components' => [
                    ['category_id' => $monitor->id, 'is_multi' => false],
                    ['category_id' => $cpu->id, 'is_multi' => false],
                    ['category_id' => $ram->id, 'is_multi' => true],
                ],
            ])
            ->assertSessionHasNoErrors();

        $components = $aio->fresh()->components;

        // Urutan tersimpan persis seperti yang dikirim form.
        $this->assertSame(['monitor', 'cpu', 'ram'], $components->pluck('slot_key')->all());
        // Kategori baru dapat kunci dari slug namanya.
        $this->assertSame('monitor', $components->firstWhere('category_id', $monitor->id)->slot_key);
        $this->assertTrue($components->firstWhere('category_id', $ram->id)->is_multi);
        // Yang tidak dikirim ikut terhapus.
        $this->assertCount(3, $components);
    }

    public function test_slot_defs_fall_back_to_legacy_when_no_component_configured(): void
    {
        $fresh = PcBuilderCategory::create(['name' => 'PC Baru', 'is_active' => true]);

        $this->assertSame(
            array_keys(PcPackage::SLOT_CATEGORIES),
            collect($fresh->slotDefs())->pluck('key')->all(),
        );
    }

    /** Komponen yang dilepas tidak boleh lagi muncul sebagai pilihan di halaman rakit. */
    public function test_product_options_follow_the_component_set(): void
    {
        $aio = PcBuilderCategory::where('name', 'PC AIO')->firstOrFail();

        $this->sku('CPU');
        $this->sku('PC CASE');

        $service = app(PcPackageService::class);

        $categoriesFor = fn () => collect($service->productOptions(null, $aio->id))
            ->pluck('category')->unique()->values()->all();

        // Tanpa komponen terdaftar, jalur cadangan memunculkan semua slot lama.
        $this->assertContains('PC CASE', $categoriesFor());

        // Dikonfigurasi tanpa casing — pilihan casing harus hilang.
        $aio->components()->create([
            'category_id' => Category::where('name', 'CPU')->firstOrFail()->id,
            'slot_key'    => 'cpu',
            'sort_order'  => 0,
            'is_multi'    => false,
        ]);
        PcPackageService::flushProductOptionsCache();

        $this->assertNotContains('PC CASE', $categoriesFor());
        $this->assertContains('CPU', $categoriesFor());
    }

    /** Item paket yang slotnya sudah dilepas tetap terbaca, tidak bikin error. */
    public function test_package_items_survive_a_removed_component(): void
    {
        $aio = PcBuilderCategory::where('name', 'PC AIO')->firstOrFail();
        $case = $this->sku('PC CASE');

        $package = PcPackage::create([
            'builder_category_id' => $aio->id,
            'name'                => 'AIO Lama',
            'type'                => 'gaming',
            'budget_tier'         => '5-10jt',
            'is_active'           => true,
        ]);
        $package->items()->create([
            'product_sku_id' => $case->id,
            'component_slot' => 'case',
            'quantity'       => 1,
        ]);

        // Kategori dikonfigurasi ulang tanpa slot casing.
        $aio->components()->create([
            'category_id' => Category::where('name', 'CPU')->firstOrCreate(
                ['name' => 'CPU'],
                ['slug' => 'cpu', 'is_active' => true],
            )->id,
            'slot_key'    => 'cpu',
            'sort_order'  => 0,
            'is_multi'    => false,
        ]);

        $this->assertSame('case', $package->fresh()->items->first()->component_slot);

        $user = $this->admin('pc-builder-category-page', 'pc-package-page', 'pc-package-edit');
        $this->actingAs($user)
            ->get(route('master.pc-packages.edit', $package->id))
            ->assertOk();
    }

    /** Halaman kompatibilitas dulu punya salinan slot hardcode-nya sendiri. */
    public function test_compatibility_form_slots_follow_the_builder_category(): void
    {
        $aio = PcBuilderCategory::where('name', 'PC AIO')->firstOrFail();

        $this->sku('CPU');
        $this->sku('PC CASE');

        $aio->components()->create([
            'category_id' => Category::where('name', 'CPU')->firstOrFail()->id,
            'slot_key'    => 'cpu',
            'sort_order'  => 0,
            'is_multi'    => false,
        ]);

        $user = $this->admin('pc-compatibility-page', 'pc-compatibility-create');

        $this->actingAs($user)
            ->get(route('master.pc-compatibility.create', ['builder_category_id' => $aio->id]))
            ->assertOk()
            ->assertInertia(function ($page) {
                $props = $page->toArray()['props'];

                $this->assertSame(
                    ['cpu'],
                    collect($props['slotDefs'])->pluck('key')->all(),
                );

                // Produk casing tidak boleh ikut terkirim untuk kategori tanpa slot casing.
                $this->assertNotContains(
                    'PC CASE',
                    collect($props['slotProducts'])->pluck('category_name')->all(),
                );
            });
    }

    /** Tab rekomendasi menyaring paket per bentuk rakitan, jadi kuncinya harus ikut terkirim. */
    public function test_builder_payload_carries_the_builder_category_of_each_package(): void
    {
        $mini = PcBuilderCategory::where('name', 'PC Mini')->firstOrFail();
        $cpu  = $this->sku('CPU');

        $package = PcPackage::create([
            'builder_category_id' => $mini->id,
            'name'                => 'Mini Hemat',
            'type'                => 'office',
            'budget_tier'         => '3-5jt',
            'is_active'           => true,
        ]);
        $package->items()->create([
            'product_sku_id' => $cpu->id,
            'component_slot' => 'cpu',
            'quantity'       => 1,
        ]);

        $service = app(PcPackageService::class);
        $payload = collect($service->formatForBuilder($service->getAllForBuilder()))
            ->firstWhere('id', $package->id);

        $this->assertSame($mini->id, $payload['builder_category_id']);
    }
}
