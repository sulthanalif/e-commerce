<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PcPackage;
use App\Models\Product;
use App\Models\ProductSku;
use App\Services\PcPackageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PcPackageMultiSlotTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_gpu_is_optional_but_cpu_ram_storage_are_not(): void
    {
        $service = app(PcPackageService::class);

        // Tanpa GPU — harus lolos.
        $service->validateRequiredSlots([
            ['component_slot' => 'cpu'],
            ['component_slot' => 'ram'],
            ['component_slot' => 'ssd'],
        ]);

        $this->expectException(ValidationException::class);
        $service->validateRequiredSlots([
            ['component_slot' => 'cpu'],
            ['component_slot' => 'gpu'],
        ]);
    }
}
