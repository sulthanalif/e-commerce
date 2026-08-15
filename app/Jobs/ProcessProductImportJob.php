<?php

namespace App\Jobs;

use App\Imports\ProductCombinedImport;
use App\Imports\ProductParentImport;
use App\Imports\ProductPriceUpdateImport;
use App\Imports\ProductSkuImport;
use App\Models\ActivityLog;
use App\Models\ProductImport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ProcessProductImportJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;
    public int $tries   = 1;

    public function __construct(private string $importId) {}

    public function handle(): void
    {
        $record = ProductImport::find($this->importId);
        if (! $record) return;

        $record->update(['status' => 'processing']);

        try {
            $rows = $this->parseFile(Storage::path($record->file_path));

            if ($rows === null) {
                $record->update(['status' => 'failed', 'summary' => 'File kosong atau hanya berisi header.']);
                $this->catat($record, 'File kosong atau hanya berisi header.');
                return;
            }

            $importer = match ($record->type) {
                'combined' => new ProductCombinedImport(),
                'parent'   => new ProductParentImport(),
                'sku'      => new ProductSkuImport(),
                'prices'   => new ProductPriceUpdateImport(),
                default    => throw new \InvalidArgumentException("Tipe import tidak dikenal: {$record->type}"),
            };

            // Commit every chunk in its own transaction — if a later chunk hits
            // the queue timeout, rows already imported stay saved.
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::transaction(fn () => $importer->import($chunk));
            }

            $summary = $this->buildSummary($record->type, $importer);

            $record->update([
                'status'  => 'done',
                'summary' => $summary,
                'errors'  => $importer->errors,
            ]);

            $this->catat($record, $summary, $this->detail($importer));
        } catch (\Throwable $e) {
            Log::error('ProcessProductImportJob gagal: ' . $e->getMessage(), ['exception' => $e, 'import_id' => $record->id]);
            $record->update(['status' => 'failed', 'summary' => 'Kesalahan pada sistem saat memproses import.']);
            $this->catat($record, 'Import gagal diproses.');
        } finally {
            Storage::delete($record->file_path);
        }
    }

    /**
     * Job jalan tanpa sesi login, jadi pelakunya diambil dari pengunggah file —
     * kalau tidak, semua import tercatat atas nama "sistem".
     */
    /**
     * Detail perubahan harga per SKU. Importer lain baru mencatat jumlah, jadi
     * ringkasan teksnya sudah cukup — tidak ada daftar item yang bisa diambil.
     */
    private function detail(object $importer): ?array
    {
        if (! $importer instanceof ProductPriceUpdateImport || ! $importer->changes) {
            return null;
        }

        $rupiah = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');

        return [
            'items' => array_map(fn ($c) => [
                'label'   => $c['label'],
                'changes' => [['label' => 'Harga', 'before' => $rupiah($c['before']), 'after' => $rupiah($c['after'])]],
            ], $importer->changes),
        ];
    }

    private function catat(ProductImport $record, string $ringkasan, ?array $detail = null): void
    {
        $jenis = match ($record->type) {
            'combined' => 'produk lengkap',
            'parent'   => 'produk parent',
            'sku'      => 'SKU',
            'prices'   => 'update harga',
            default    => $record->type,
        };

        // Ringkasan sukses sudah diawali kata "Import", jadi tidak perlu diulang.
        $teks = str_starts_with($ringkasan, 'Import') || str_starts_with($ringkasan, 'Update')
            ? $ringkasan
            : "Import {$jenis}: {$ringkasan}";

        ActivityLog::record(
            'product',
            'import',
            $teks,
            ProductImport::class,
            $record->id,
            "Import {$jenis}",
            $record->user ?? 'sistem',
            $detail,
        );
    }

    private function buildSummary(string $type, object $importer): string
    {
        $summary = match ($type) {
            'combined' => "Import selesai: {$importer->products} produk dibuat, {$importer->skus} SKU dibuat.",
            'parent'   => "Import selesai: {$importer->created} produk berhasil dibuat.",
            'sku'      => "Import SKU selesai: {$importer->created} dibuat, {$importer->updated} diperbarui.",
            'prices'   => "Update harga selesai: {$importer->updated} SKU diperbarui.",
        };
        if ($importer->skipped > 0) $summary .= " {$importer->skipped} baris dilewati.";
        return $summary;
    }

    private function parseFile(string $path): ?array
    {
        $allRows = Excel::toArray([], $path);
        $sheet   = $allRows[0] ?? [];

        if (count($sheet) <= 1) return null;

        $headers = array_map('trim', $sheet[0]);
        $rows    = [];
        foreach (array_slice($sheet, 1) as $row) {
            if (count($row) !== count($headers)) continue;
            $mapped = array_combine($headers, array_map(fn ($v) => trim((string) $v), $row));
            if (empty(array_filter($mapped))) continue;
            $rows[] = $mapped;
        }

        return empty($rows) ? null : $rows;
    }
}
