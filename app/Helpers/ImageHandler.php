<?php

namespace App\Helpers;

use FFMpeg\Coordinate\Dimension;
use FFMpeg\FFMpeg;
use FFMpeg\Format\Video\X264;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class ImageHandler
{
    public static function upload(
        UploadedFile $file,
        string $directory,
        ?string $oldPath = null,
        ?int $width = 800,
        int $quality = 80
    ): string {
        if ($oldPath) {
            self::delete($oldPath);
        }

        if (str_starts_with($file->getMimeType() ?? '', 'video/')) {
            return self::uploadVideo($file, $directory);
        }

        // Gambar: resize & konversi ke WebP
        $filename = Str::random(20) . '.webp';
        $path     = "{$directory}/{$filename}";
        $image    = Image::read($file);
        if ($width) {
            $image->scale(width: $width);
        }
        Storage::disk('public')->put($path, (string) $image->toWebp($quality));

        return $path;
    }

    public static function saveRaw(UploadedFile $file, string $directory): string
    {
        $ext      = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $filename = Str::random(20) . '_pending.' . $ext;
        $path     = "{$directory}/{$filename}";
        Storage::disk('public')->put($path, fopen($file->getRealPath(), 'r'));
        return $path;
    }

    public static function processRaw(string $rawPath, ?int $width = 800, int $quality = 80): string
    {
        if (! Storage::disk('public')->exists($rawPath)) {
            return $rawPath;
        }

        $fullPath = Storage::disk('public')->path($rawPath);
        $dir      = dirname($rawPath);

        if (str_starts_with(mime_content_type($fullPath) ?: '', 'video/') ||
            preg_match('/\.(mp4|webm|mov|avi|ogv)$/i', $rawPath)) {
            $processed = self::compressVideoFromPath($fullPath, $dir);
            Storage::disk('public')->delete($rawPath);
            return $processed;
        }

        $filename      = Str::random(20) . '.webp';
        $processedPath = "{$dir}/{$filename}";
        $image         = Image::read($fullPath);
        if ($width) $image->scale(width: $width);
        Storage::disk('public')->put($processedPath, (string) $image->toWebp($quality));
        Storage::disk('public')->delete($rawPath);

        return $processedPath;
    }

    private static function compressVideoFromPath(string $inputPath, string $outputDir): string
    {
        $filename    = Str::random(20) . '.mp4';
        $storagePath = "{$outputDir}/{$filename}";
        $tmpOutput   = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filename;

        try {
            $ffmpeg = FFMpeg::create([
                'ffmpeg.binaries'  => env('FFMPEG_BINARY', 'ffmpeg'),
                'ffprobe.binaries' => env('FFPROBE_BINARY', 'ffprobe'),
                'timeout'          => 3600,
                'ffmpeg.threads'   => 0,
            ]);

            $video  = $ffmpeg->open($inputPath);
            $format = new X264('aac', 'libx264');
            $format->setKiloBitrate(1200)->setAudioKiloBitrate(128);
            $video->filters()
                  ->resize(new Dimension(1280, 720), \FFMpeg\Filters\Video\ResizeFilter::RESIZEMODE_SCALE_WIDTH)
                  ->synchronize();
            $video->save($format, $tmpOutput);

            Storage::disk('public')->put($storagePath, file_get_contents($tmpOutput));
            return $storagePath;
        } finally {
            if (file_exists($tmpOutput)) @unlink($tmpOutput);
        }
    }

    public static function uploadVideo(UploadedFile $file, string $directory): string
    {
        return self::compressVideoFromPath($file->getRealPath(), $directory);
    }

    public static function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function getUrl(?string $path): ?string
    {
        if (!$path) return null;
        return Storage::url($path);
    }
}
