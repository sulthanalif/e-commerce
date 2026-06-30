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

            $downloaded = false;
            try {
                if (str_starts_with($pendingPath, 'http://') || str_starts_with($pendingPath, 'https://')) {
                    $pendingPath = $this->downloadToTemp($pendingPath);
                    $downloaded  = true;
                }

                if (! file_exists($pendingPath)) {
                    ProductImage::where('id', $imageId)->delete();
                    continue;
                }

                $path = ImageHandler::processFromPath($pendingPath, 'products');
                ProductImage::where('id', $imageId)->update(['image_path' => $path]);
            } catch (\Throwable $e) {
                Log::error('ProcessProductImages job failed', [
                    'image_id'  => $imageId,
                    'source'    => $pendingPath,
                    'error'     => $e->getMessage(),
                ]);
                ProductImage::where('id', $imageId)->delete();
            } finally {
                if ($downloaded && file_exists($pendingPath)) @unlink($pendingPath);
                if (! $downloaded && file_exists($pendingPath)) @unlink($pendingPath);
            }
        }
    }

    private function downloadToTemp(string $url): string
    {
        $dir = storage_path('app/pending');
        if (! is_dir($dir)) mkdir($dir, 0755, true);

        // sink writes directly to disk — avoids loading entire body into memory
        // and sidesteps stream-consumed issues with repeated Http calls
        $tmp = $dir . '/' . \Illuminate\Support\Str::random(20) . '.tmp';

        $response = \Illuminate\Support\Facades\Http::timeout(60)->sink($tmp)->get($url);

        if (! $response->successful()) {
            @unlink($tmp);
            throw new \RuntimeException("Gagal download: HTTP {$response->status()} — {$url}");
        }

        if (filesize($tmp) > 10 * 1024 * 1024) {
            @unlink($tmp);
            throw new \RuntimeException("Ukuran gambar melebihi 10MB: {$url}");
        }

        // Detect MIME from file content (more reliable than Content-Type header)
        $mime    = mime_content_type($tmp) ?: '';
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (! in_array($mime, $allowed)) {
            @unlink($tmp);
            throw new \RuntimeException("Tipe file tidak didukung: {$mime}");
        }

        $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? 'jpg';
        $path = $dir . '/' . \Illuminate\Support\Str::random(20) . '.' . $ext;
        rename($tmp, $path);

        return $path;
    }
}
