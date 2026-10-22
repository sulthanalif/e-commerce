<?php

namespace App\Jobs;

use App\Helpers\ImageHandler;
use App\Http\Controllers\ProductCatalogController;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Menyiapkan thumbnail katalog di background saat halaman Generate Katalog dibuka,
 * supaya download pertama tidak habis waktu untuk resize ratusan foto.
 */
class WarmCatalogThumbs implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;
    public int $tries   = 1;

    public function handle(): void
    {
        set_time_limit(0); // bisa jalan setelah response (dispatchAfterResponse), ribuan foto butuh beberapa menit
        Product::with('images')->chunkById(100, function ($products) {
            foreach ($products as $p) {
                $path = ImageHandler::firstImagePath($p->images);
                if ($path) ProductCatalogController::thumb($path);
            }
        });
    }
}
