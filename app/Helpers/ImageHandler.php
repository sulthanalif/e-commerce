<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Str;

class ImageHandler
{
    /**
     * Upload, Optimasi, dan Hapus file lama jika ada.
     * * @param UploadedFile $file File dari request
     * @param string $directory Folder tujuan di dalam 'public'
     * @param string|null $oldPath Path file lama untuk dihapus
     * @param int|null $width Lebar maksimal (opsional)
     * @param int $quality Kualitas gambar (1-100)
     * @return string Path file yang berhasil disimpan
     */
    public static function upload(
        UploadedFile $file, 
        string $directory, 
        ?string $oldPath = null, 
        ?int $width = 800, 
        int $quality = 80
    ): string {
        // 1. Hapus file lama jika ada proses update
        if ($oldPath) {
            self::delete($oldPath);
        }

        // 2. Buat nama file unik dengan ekstensi .webp (untuk kompresi terbaik)
        $filename = Str::random(20) . '.webp';
        $path = "{$directory}/{$filename}";

        // 3. Proses Gambar (Resize & Kompres) tanpa mengurangi kualitas secara visual
        $image = Image::read($file);
        
        if ($width) {
            $image->scale(width: $width); // Scale proporsional
        }

        // 4. Simpan ke Storage (Disk Public)
        // Encode ke webp dengan kualitas yang ditentukan
        Storage::disk('public')->put($path, (string) $image->toWebp($quality));

        return $path;
    }

    /**
     * Hapus gambar dari storage.
     */
    public static function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Mendapatkan URL lengkap untuk ditampilkan di Frontend.
     */
    public static function getUrl(?string $path): ?string
    {
        if (!$path) return null;
        return Storage::url($path);
    }
}