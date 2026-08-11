<?php

namespace App\Helpers;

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
            return self::storeVideoFromStream($file->getRealPath(), $directory, $file->getClientOriginalExtension());
        }

        return self::convertToWebp($file->getRealPath(), $directory, $width, $quality);
    }

    public static function processFromPath(string $inputPath, string $directory, ?int $width = 800, int $quality = 80): string
    {
        if (! file_exists($inputPath)) {
            throw new \RuntimeException("File tidak ditemukan: {$inputPath}");
        }

        $mime = mime_content_type($inputPath) ?: '';

        if (str_starts_with($mime, 'video/')) {
            return self::storeVideoFromStream($inputPath, $directory);
        }

        return self::convertToWebp($inputPath, $directory, $width, $quality);
    }

    public static function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function getUrl(?string $path): ?string
    {
        if (! $path) return null;
        if (str_starts_with($path, 'http')) return $path;

        return Storage::url($path);
    }

    public static function isVideo(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm', 'avi']);
    }

    /** Returns the first non-video image_path from an eager-loaded images collection, or null. */
    public static function firstImagePath($images): ?string
    {
        return $images->first(fn ($img) => ! self::isVideo($img->image_path))?->image_path;
    }

    private static function convertToWebp(string $inputPath, string $directory, ?int $width, int $quality): string
    {
        $path  = "{$directory}/" . Str::random(20) . '.webp';
        $image = Image::read($inputPath);
        if ($width) $image->scaleDown(width: $width);
        Storage::disk('public')->put($path, (string) $image->toWebp($quality));

        return $path;
    }

    private static function storeVideoFromStream(string $inputPath, string $directory, string $ext = ''): string
    {
        $allowedExt = ['mp4', 'mov', 'webm', 'avi'];
        $ext        = in_array(strtolower($ext), $allowedExt) ? strtolower($ext) : (pathinfo($inputPath, PATHINFO_EXTENSION) ?: 'mp4');
        $ext        = in_array($ext, $allowedExt) ? $ext : 'mp4';
        $storagePath = "{$directory}/" . Str::random(20) . ".{$ext}";
        $stream      = fopen($inputPath, 'rb');

        try {
            Storage::disk('public')->put($storagePath, $stream);
        } finally {
            if (is_resource($stream)) fclose($stream);
        }

        return $storagePath;
    }
}
