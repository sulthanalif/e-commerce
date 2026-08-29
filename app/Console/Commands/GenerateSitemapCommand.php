<?php

namespace App\Console\Commands;

use App\Http\Controllers\SitemapController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateSitemapCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a static sitemap.xml file in the public directory';

    /**
     * Execute the console command.
     */
    public function handle(SitemapController $controller): int
    {
        $this->info('Mengumpulkan URL untuk sitemap...');

        $urls = $controller->collectSitemapUrls();
        $xml = view('sitemap', ['urls' => $urls])->render();

        $path = public_path('sitemap.xml');
        File::put($path, $xml);

        $this->info("Berhasil membuat sitemap.xml di: {$path}");
        $this->info("Total URL terdaftar: " . count($urls));

        return Command::SUCCESS;
    }
}
