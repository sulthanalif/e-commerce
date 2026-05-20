<?php

namespace App\Http\Controllers;

use App\Exports\ProductParentTemplateExport;
use App\Exports\ProductSkuTemplateExport;
use App\Imports\ProductParentImport;
use App\Imports\ProductSkuImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ProductImportController extends Controller
{
    // ───────────────────────────────────────────────
    // Template Downloads (.xlsx)
    // ───────────────────────────────────────────────

    public function templateParent()
    {
        return Excel::download(new ProductParentTemplateExport(), 'template_produk_parent.xlsx');
    }

    public function templateSku()
    {
        return Excel::download(new ProductSkuTemplateExport(), 'template_produk_sku.xlsx');
    }

    // ───────────────────────────────────────────────
    // Import Handlers
    // ───────────────────────────────────────────────

    public function importParent(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.mimes' => 'Format file harus xlsx, xls, atau csv.',
        ]);

        $allRows = Excel::toArray([], $request->file('file'));
        $sheet   = $allRows[0] ?? [];

        if (count($sheet) <= 1) {
            return back()->with('error', 'File kosong atau hanya berisi header.');
        }

        $headers = array_map('trim', $sheet[0]);
        $rows    = [];
        foreach (array_slice($sheet, 1) as $row) {
            if (count($row) !== count($headers)) continue;
            $mapped = array_combine($headers, array_map(fn($v) => trim((string) $v), $row));
            if (empty(array_filter($mapped))) continue; // lewati baris kosong
            $rows[] = $mapped;
        }

        if (empty($rows)) {
            return back()->with('error', 'Tidak ada data yang dapat diproses.');
        }

        $importer = new ProductParentImport();
        DB::transaction(fn () => $importer->import($rows));

        return $this->importResponse($importer->errors, $importer->created, $importer->skipped, 'produk');
    }

    public function importSku(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.mimes' => 'Format file harus xlsx, xls, atau csv.',
        ]);

        $allRows = Excel::toArray([], $request->file('file'));
        $sheet   = $allRows[0] ?? [];

        if (count($sheet) <= 1) {
            return back()->with('error', 'File kosong atau hanya berisi header.');
        }

        $headers = array_map('trim', $sheet[0]);
        $rows    = [];
        foreach (array_slice($sheet, 1) as $row) {
            if (count($row) !== count($headers)) continue;
            $mapped = array_combine($headers, array_map(fn($v) => trim((string) $v), $row));
            if (empty(array_filter($mapped))) continue;
            $rows[] = $mapped;
        }

        if (empty($rows)) {
            return back()->with('error', 'Tidak ada data yang dapat diproses.');
        }

        $importer = new ProductSkuImport();
        DB::transaction(fn () => $importer->import($rows));

        return $this->importResponse($importer->errors, $importer->created, $importer->skipped, 'SKU');
    }

    // ───────────────────────────────────────────────
    // Helper
    // ───────────────────────────────────────────────

    private function importResponse(array $errors, int $created, int $skipped, string $label)
    {
        $summary = "Import selesai: {$created} {$label} berhasil dibuat.";
        if ($skipped > 0) {
            $summary .= " {$skipped} baris dilewati.";
        }

        return back()
            ->with('import_summary', $summary)
            ->with('import_errors', $errors);
    }
}
