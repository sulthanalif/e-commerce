<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MakeModuleLogic extends Command
{
    protected $signature = 'make:module-logic {name}';
    protected $description = 'Membangun Service, Repository, dan Interface dalam satu perintah';

    public function handle()
    {
        $name = ucfirst($this->argument('name'));

        // Daftar file yang akan dibuat
        $manifest = [
            'service'   => [app_path("Services"), "{$name}Service.php"],
            'repository' => [app_path("Repositories"), "{$name}Repository.php"],
            'interface'  => [app_path("Interfaces"), "{$name}RepositoryInterface.php"],
        ];

        $this->info("Menyiapkan pondasi untuk modul {$name}...");

        foreach ($manifest as $stub => $fileInfo) {
            $this->generateFile($name, $stub, $fileInfo[0], $fileInfo[1]);
        }

        $this->info("--------------------------------------------------");
        $this->info("Modul Logic {$name} Berhasil Dibangun! 👑");
        $this->info("Jangan lupa daftarkan binding di AppServiceProvider.");
        $this->info("--------------------------------------------------");
    }

    protected function generateFile($name, $stubName, $destPath, $fileName)
    {
        if (!File::isDirectory($destPath)) {
            File::makeDirectory($destPath, 0755, true);
        }

        $filePath = "{$destPath}/{$fileName}";
        $stubPath = base_path("stubs/custom/{$stubName}.stub");

        if (!File::exists($stubPath)) {
            $this->error("Aduh! Stub {$stubName}.stub tidak ditemukan.");
            return;
        }

        $content = File::get($stubPath);
        $finalContent = str_replace('{{class}}', $name, $content);

        File::put($filePath, $finalContent);
        $this->comment("Berhasil mencetak: {$fileName}");
    }
}