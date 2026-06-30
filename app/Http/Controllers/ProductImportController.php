<?php

namespace App\Http\Controllers;

use App\Exports\ProductCombinedTemplateExport;
use App\Exports\ProductParentTemplateExport;
use App\Exports\ProductPriceExport;
use App\Exports\ProductSkuTemplateExport;
use App\Imports\ProductCombinedImport;
use App\Imports\ProductParentImport;
use App\Imports\ProductPriceUpdateImport;
use App\Imports\ProductSkuImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class ProductImportController extends Controller
{
    // ───────────────────────────────────────────────
    // Template Downloads
    // ───────────────────────────────────────────────

    public function templateCombined()
    {
        return Excel::download(new ProductCombinedTemplateExport(), 'template_produk_lengkap.xlsx');
    }

    public function templateParent()
    {
        return Excel::download(new ProductParentTemplateExport(), 'template_produk_parent.xlsx');
    }

    public function templateSku()
    {
        return Excel::download(new ProductSkuTemplateExport(), 'template_produk_sku.xlsx');
    }

    public function exportPrices()
    {
        $filename = 'template_update_harga.xlsx';
        return Excel::download(new ProductPriceExport(), $filename);
    }

    // ───────────────────────────────────────────────
    // Import Handlers
    // ───────────────────────────────────────────────

    public function importCombined(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], ['file.mimes' => 'Format file harus xlsx, xls, atau csv.']);

        try {
            $rows = $this->parseFile($request->file('file'));
            if ($rows === null) return back()->with('error', 'File kosong atau hanya berisi header.');

            $importer = new ProductCombinedImport();
            DB::transaction(fn () => $importer->import($rows));

            $summary = "Import selesai: {$importer->products} produk dibuat, {$importer->skus} SKU dibuat.";
            if ($importer->skipped > 0) $summary .= " {$importer->skipped} baris dilewati.";

            return back()->with('success', $summary)->with('import_errors', $importer->errors);
        } catch (\Throwable $th) {
            Log::error('Import gabungan gagal: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'Kesalahan pada sistem saat melakukan import.');
        }
    }

    public function importParent(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], ['file.mimes' => 'Format file harus xlsx, xls, atau csv.']);

        try {
            $rows = $this->parseFile($request->file('file'));
            if ($rows === null) return back()->with('error', 'File kosong atau hanya berisi header.');

            $importer = new ProductParentImport();
            DB::transaction(fn () => $importer->import($rows));

            $summary = "Import selesai: {$importer->created} produk berhasil dibuat.";
            if ($importer->skipped > 0) $summary .= " {$importer->skipped} baris dilewati.";

            return back()->with('success', $summary)->with('import_errors', $importer->errors);
        } catch (\Throwable $th) {
            Log::error('Import produk gagal: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'Kesalahan pada sistem saat melakukan import produk.');
        }
    }

    public function importSku(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], ['file.mimes' => 'Format file harus xlsx, xls, atau csv.']);

        try {
            $rows = $this->parseFile($request->file('file'));
            if ($rows === null) return back()->with('error', 'File kosong atau hanya berisi header.');

            $importer = new ProductSkuImport();
            DB::transaction(fn () => $importer->import($rows));

            $summary = "Import SKU selesai: {$importer->created} dibuat, {$importer->updated} diperbarui.";
            if ($importer->skipped > 0) $summary .= " {$importer->skipped} baris dilewati.";

            return back()->with('success', $summary)->with('import_errors', $importer->errors);
        } catch (\Throwable $th) {
            Log::error('Import SKU gagal: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'Kesalahan pada sistem saat melakukan import SKU.');
        }
    }

    public function importPrices(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], ['file.mimes' => 'Format file harus xlsx, xls, atau csv.']);

        try {
            $rows = $this->parseFile($request->file('file'));
            if ($rows === null) return back()->with('error', 'File kosong atau hanya berisi header.');

            $importer = new ProductPriceUpdateImport();
            DB::transaction(fn () => $importer->import($rows));

            $summary = "Update harga selesai: {$importer->updated} SKU diperbarui.";
            if ($importer->skipped > 0) $summary .= " {$importer->skipped} baris dilewati.";

            return back()->with('success', $summary)->with('import_errors', $importer->errors);
        } catch (\Throwable $th) {
            Log::error('Import harga gagal: ' . $th->getMessage(), ['exception' => $th]);
            return back()->with('error', 'Kesalahan pada sistem saat melakukan import harga.');
        }
    }

    // ───────────────────────────────────────────────
    // Helpers
    // ───────────────────────────────────────────────

    private function parseFile(\Illuminate\Http\UploadedFile $file): ?array
    {
        $allRows = Excel::toArray([], $file);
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
