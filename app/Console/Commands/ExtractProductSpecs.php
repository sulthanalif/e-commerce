<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Services\ProductSpecExtractor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Dua langkah: tanpa --apply AI membaca deskripsi dan hasilnya hanya ditulis ke file pratinjau;
 * --apply menyimpan isi file itu ke produk. Yang disimpan = yang sudah dicek, tanpa panggil AI lagi.
 */
class ExtractProductSpecs extends Command
{
    protected $signature = 'ai:extract-specs
        {--apply : Simpan hasil pratinjau ke produk}
        {--product= : Proses satu produk saja (slug atau ID), hasil lamanya ditimpa}
        {--limit=0 : Maksimal produk yang diproses di putaran ini}
        {--fresh : Hapus pratinjau lama dan mulai dari awal}';

    protected $description = 'Pindahkan poin spek dari deskripsi produk ke kolom spesifikasi memakai AI. Deskripsi tidak diubah, spek lama tidak ditimpa.';

    public function handle(ProductSpecExtractor $extractor): int
    {
        return $this->option('apply') ? $this->apply() : $this->preview($extractor);
    }

    private function dir(): string
    {
        return storage_path('app/spec-extract');
    }

    private function load(): array
    {
        $file = $this->dir() . '/preview.json';
        return File::exists($file) ? (json_decode(File::get($file), true) ?: []) : [];
    }

    private function save(array $results): void
    {
        File::ensureDirectoryExists($this->dir());
        File::put($this->dir() . '/preview.json', json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    private function preview(ProductSpecExtractor $extractor): int
    {
        $results = $this->option('fresh') ? [] : $this->load();
        $one     = $this->option('product');
        $limit   = (int) $this->option('limit');

        $products = Product::query()
            ->whereNotNull('description')->where('description', '!=', '')
            ->when($one, fn ($q) => $q->where(fn ($q) => $q->where('slug', $one)->orWhere('id', $one)))
            ->orderBy('name')
            ->get(['id', 'name', 'category_id', 'description', 'specifications']);

        if ($one && $products->isEmpty()) {
            $this->error("Produk {$one} tidak ditemukan.");
            return self::FAILURE;
        }


        $todo = $products->filter(fn ($p) => $one || !isset($results[$p->id]));
        if ($limit > 0) $todo = $todo->take($limit);

        $this->info("Memproses {$todo->count()} produk (" . ($products->count() - $todo->count()) . ' sudah ada di pratinjau, dilewati).');
        $failStreak = 0;

        foreach ($todo as $p) {
            $existing = (array) ($p->specifications ?? []);
            try {
                $add = $extractor->newSpecs($p);
                $results[$p->id] = ['name' => $p->name, 'add' => $add, 'existing_count' => count($existing)];
                $failStreak = 0;
                $this->line('  ' . (count($add) ? '+' . count($add) : ' 0') . "  {$p->name}");
            } catch (\Throwable $e) {
                $results[$p->id] = ['name' => $p->name, 'add' => [], 'error' => mb_substr($e->getMessage(), 0, 300)];
                $this->warn("  !   {$p->name}: " . mb_substr($e->getMessage(), 0, 120));
                // API key salah atau kuota habis: berhenti, jangan habiskan ratusan request gagal
                if (++$failStreak >= 3) {
                    $this->save($results);
                    $this->error('3 produk berturut-turut gagal, proses dihentikan. Cek pengaturan Chat AI, lalu jalankan lagi (yang sudah berhasil tidak diulang).');
                    return self::FAILURE;
                }
            }
            $this->save($results); // simpan tiap produk, kalau proses putus tinggal jalankan lagi
        }

        $this->writeCsv($results);
        $withAdd = collect($results)->filter(fn ($r) => !empty($r['add']) && empty($r['applied_at']))->count();
        $errors  = collect($results)->filter(fn ($r) => !empty($r['error']))->count();

        $this->newLine();
        $this->info("Pratinjau: {$withAdd} produk akan mendapat spek baru, {$errors} gagal.");
        $this->line('Cek file: ' . $this->dir() . '/preview.csv');
        $this->line('Kalau sudah oke: php artisan ai:extract-specs --apply');
        $this->line('Ulangi satu produk: php artisan ai:extract-specs --product=<slug>');
        return self::SUCCESS;
    }

    private function writeCsv(array $results): void
    {
        $fh = fopen($this->dir() . '/preview.csv', 'w');
        fwrite($fh, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
        // titik koma: Excel dengan setelan Indonesia memisah kolom pakai ;
        fputcsv($fh, ['ID', 'Produk', 'Jumlah spek lama', 'Spek yang ditambahkan', 'Status'], ';');
        foreach ($results as $id => $r) {
            $add = collect($r['add'] ?? [])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n");
            $status = $r['error'] ?? (!empty($r['applied_at']) ? 'sudah disimpan' : ($add === '' ? 'tidak ada spek baru' : 'siap'));
            fputcsv($fh, [$id, $r['name'], $r['existing_count'] ?? '', $add, $status], ';');
        }
        fclose($fh);
    }

    private function apply(): int
    {
        $results = $this->load();
        $ready   = array_filter($results, fn ($r) => !empty($r['add']) && empty($r['applied_at']));

        if (!$ready) {
            $this->info('Tidak ada yang perlu disimpan. Jalankan dulu tanpa --apply untuk membuat pratinjau.');
            return self::SUCCESS;
        }
        if (!$this->confirm('Tambahkan spek ke ' . count($ready) . ' produk? Deskripsi tidak diubah.')) {
            return self::FAILURE;
        }

        $done = 0;
        foreach ($ready as $id => $r) {
            $product = Product::find($id);
            if (!$product) continue;

            // dicek ulang: spek yang diisi manual setelah pratinjau tidak ditimpa
            $specs = (array) ($product->specifications ?? []);
            $add   = ProductSpecExtractor::onlyNew($specs, $r['add']);

            if ($add) {
                $product->update(['specifications' => $specs + $add]);
                ActivityLog::record('product', 'update', '[AI Spek] Menambah ' . count($add) . " spek dari deskripsi: {$product->name}",
                    Product::class, $product->id, $product->name, 'auto', ['added' => $add]);
                $done++;
            }
            $results[$id]['applied_at'] = now()->toDateTimeString();
        }

        $this->save($results);
        $this->writeCsv($results);
        $this->info("Selesai: {$done} produk mendapat spek baru.");
        return self::SUCCESS;
    }
}
