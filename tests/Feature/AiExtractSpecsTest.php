<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Services\AiProviderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AiExtractSpecsTest extends TestCase
{
    use DatabaseTransactions;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // pratinjau ditulis ke folder sementara, bukan storage asli
        $this->storage = sys_get_temp_dir() . '/spec-test-' . uniqid();
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    public function test_preview_then_apply_adds_only_new_specs_and_keeps_description(): void
    {
        $category = Category::create(['name' => 'Uji', 'slug' => 'uji-' . uniqid(), 'is_active' => true]);
        $desc     = '<p>VGA kencang.</p><ul><li>12GB GDDR6X 192-bit</li><li>Boost Clock: 2550 MHz</li></ul>';
        $product  = Product::create([
            'category_id' => $category->id, 'name' => 'VGA Uji Spek', 'slug' => 'vga-' . uniqid(),
            'description' => $desc, 'is_active' => true, 'specifications' => ['vram' => '12GB (manual)'],
        ]);

        $this->mock(AiProviderService::class)->shouldReceive('chat')->once()
            ->withArgs(fn ($messages) => str_contains($messages[0]['content'], '- 12GB GDDR6X 192-bit'))
            ->andReturn(['text' => "```json\n{\"VRAM\": \"12GB GDDR6X\", \"Memory Bus\": \"192-bit\", \"Boost Clock\": \"2550 MHz\", \"Fitur\": [\"x\"]}\n```"]);

        $this->artisan('ai:extract-specs', ['--product' => $product->slug])->assertSuccessful();

        // pratinjau belum mengubah produk
        $this->assertSame(['vram' => '12GB (manual)'], $product->fresh()->specifications);
        $this->assertFileExists($this->storage . '/app/spec-extract/preview.csv');

        $this->artisan('ai:extract-specs', ['--apply' => true])
            ->expectsConfirmation('Tambahkan spek ke 1 produk? Deskripsi tidak diubah.', 'yes')
            ->assertSuccessful();

        $fresh = $product->fresh();
        // VRAM sudah ada (beda huruf besar kecil) jadi tidak ditimpa, nilai non-teks dibuang
        $this->assertSame(['vram' => '12GB (manual)', 'Memory Bus' => '192-bit', 'Boost Clock' => '2550 MHz'], $fresh->specifications);
        $this->assertSame($desc, $fresh->description);

        // apply kedua tidak mengulang
        $this->artisan('ai:extract-specs', ['--apply' => true])
            ->expectsOutputToContain('Tidak ada yang perlu disimpan')->assertSuccessful();
    }
}
