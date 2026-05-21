<?php

namespace App\Jobs;

use App\Helpers\ImageHandler;
use App\Models\ProductImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessProductImages implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;
    public int $tries   = 1;

    public function __construct(
        private array $imageIds,
        private array $pendingPaths
    ) {}

    public function handle(): void
    {
        foreach ($this->pendingPaths as $index => $pendingPath) {
            $imageId = $this->imageIds[$index] ?? null;
            if (! $imageId) continue;

            try {
                if (! file_exists($pendingPath)) {
                    ProductImage::where('id', $imageId)->delete();
                    continue;
                }

                $path = ImageHandler::processFromPath($pendingPath, 'products');
                ProductImage::where('id', $imageId)->update(['image_path' => $path]);
            } catch (\Throwable $e) {
                Log::error('ProcessProductImages job failed', [
                    'image_id'       => $imageId,
                    'error'          => $e->getMessage(),
                    'exception'      => get_class($e),
                    'file'           => $e->getFile() . ':' . $e->getLine(),
                    'pending_exists' => file_exists($pendingPath),
                    'pending_size'   => file_exists($pendingPath) ? filesize($pendingPath) : 0,
                ]);
                ProductImage::where('id', $imageId)->delete();
            } finally {
                if (file_exists($pendingPath)) @unlink($pendingPath);
            }
        }
    }
}
