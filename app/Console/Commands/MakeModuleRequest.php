<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeModuleRequest extends Command
{
    protected $signature = 'make:module-request {fullName}';
    protected $description = 'Membuat satu pasang Request & DTO spesifik';

    public function handle()
    {
        $fullName = ucfirst($this->argument('fullName'));
        
        // Logika untuk menentukan folder (Modul)
        // Misal: "IndexUser" -> Modulnya adalah "User"
        // Kita ambil kata terakhir sebagai nama folder/modul
        $moduleName = $this->extractModuleName($fullName);

        $this->generateFile($fullName, $moduleName, 'request');
        $this->generateFile($fullName, $moduleName, 'dto');

        $this->info("--------------------------------------------------");
        $this->info("Pasangan {$fullName} Berhasil Dibuat!");
        $this->info("Folder: {$moduleName}");
        $this->info("--------------------------------------------------");
    }

    protected function extractModuleName($fullName)
    {
        // Mencari kata berawalan kapital terakhir, misal CreateProduct -> Product
        preg_match_all('/[A-Z][a-z]*/', $fullName, $matches);
        $parts = $matches[0];
        
        return end($parts) ?: $fullName;
    }

    protected function generateFile($fullName, $moduleName, $stubName)
    {
        $folderBase = ($stubName === 'request') ? "Http/Requests" : "Dto";
        $destPath = app_path("{$folderBase}/{$moduleName}");
        
        if (!File::isDirectory($destPath)) {
            File::makeDirectory($destPath, 0755, true);
        }

        $suffix = ($stubName === 'request') ? 'Request' : 'Dto';
        $fileName = "{$fullName}{$suffix}.php";
        $filePath = "{$destPath}/{$fileName}";

        $stubPath = base_path("stubs/custom/{$stubName}.stub");
        
        if (!File::exists($stubPath)) {
            $this->error("Stub {$stubName}.stub hilang dari stubs/custom/!");
            return;
        }

        $stubContent = File::get($stubPath);

        // Ganti {{full}} dengan IndexUser, dan {{class}} dengan User
        $finalContent = str_replace(
            ['{{full}}', '{{class}}'],
            [$fullName, $moduleName],
            $stubContent
        );

        File::put($filePath, $finalContent);
        $this->comment("Berhasil mencetak: {$fileName}");
    }
}