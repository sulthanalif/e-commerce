<?php

use App\Jobs\ProcessProductImportJob;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

// ponytail: import used to run synchronously in the request and time out on
// large files. It now just stores the file and dispatches a background job —
// these tests guard that the queueing side and the job's actual processing
// both still work.

function combinedCsvContent(string $productCode): string
{
    $headers = 'product_code,name,category,brand,description,short_description,warranty,tags,is_active,'
        . 'attribute_1_name,attribute_1_value,attribute_2_name,attribute_2_value,attribute_3_name,attribute_3_value,attribute_4_name,attribute_4_value,'
        . 'price,stock,weight,length,width,height,warehouse_sku,image_url_1,image_url_2,image_url_3,image_url_4,image_url_5';

    $row = "{$productCode},Produk Job {$productCode},JobQueueCat,JobQueueBrand,deskripsi test,,,,1,,,,,,,,,15000,3,200,,,,,,,,,";

    return $headers . "\n" . $row . "\n";
}

it('stores the upload and dispatches a background job instead of importing inline', function () {
    Queue::fake();
    Storage::fake('local');

    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $file = UploadedFile::fake()->createWithContent('produk.csv', combinedCsvContent('QUEUETEST1'));

    $response = $this->actingAs($user)->post(route('master.products.import.combined'), ['file' => $file]);

    $response->assertRedirect();
    expect(Product::where('product_code', 'QUEUETEST1')->exists())->toBeFalse();

    $import = ProductImport::first();
    expect($import)->not->toBeNull();
    expect($import->status)->toBe('queued');
    expect($import->type)->toBe('combined');

    Queue::assertPushed(ProcessProductImportJob::class);
});

it('processes a queued combined import job and records the result', function () {
    Storage::fake('local');

    $path = 'imports/job-test.csv';
    Storage::put($path, combinedCsvContent('QUEUETEST2'));

    $import = ProductImport::create([
        'type'      => 'combined',
        'status'    => 'queued',
        'file_path' => $path,
    ]);

    (new ProcessProductImportJob($import->id))->handle();

    $import->refresh();
    expect($import->status)->toBe('done');
    expect($import->summary)->toContain('1 produk dibuat');
    expect(Product::where('product_code', 'QUEUETEST2')->exists())->toBeTrue();
    expect(Storage::exists($path))->toBeFalse();
});
