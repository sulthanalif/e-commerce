<?php

namespace App\Http\Controllers;

use App\Exports\ProductCombinedTemplateExport;
use App\Exports\ProductParentTemplateExport;
use App\Exports\ProductPriceExport;
use App\Exports\ProductSkuTemplateExport;
use App\Jobs\ProcessProductImportJob;
use App\Models\ProductImport;
use Illuminate\Http\Request;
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
    // Import Handlers — file diterima lalu diproses di background job,
    // supaya import ratusan/ribuan baris tidak kena timeout request HTTP.
    // ───────────────────────────────────────────────

    public function importCombined(Request $request)
    {
        return $this->queueImport($request, 'combined');
    }

    public function importParent(Request $request)
    {
        return $this->queueImport($request, 'parent');
    }

    public function importSku(Request $request)
    {
        return $this->queueImport($request, 'sku');
    }

    public function importPrices(Request $request)
    {
        return $this->queueImport($request, 'prices');
    }

    public function importStatus(string $id)
    {
        $import = ProductImport::where('id', $id)
            ->where('user_id', request()->user()->id)
            ->firstOrFail();

        return response()->json([
            'status'  => $import->status,
            'summary' => $import->summary,
            'errors'  => $import->errors ?? [],
        ]);
    }

    // ───────────────────────────────────────────────
    // Helpers
    // ───────────────────────────────────────────────

    private function queueImport(Request $request, string $type)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], ['file.mimes' => 'Format file harus xlsx, xls, atau csv.']);

        $path = $request->file('file')->store('imports');

        $import = ProductImport::create([
            'user_id'   => $request->user()->id,
            'type'      => $type,
            'status'    => 'queued',
            'file_path' => $path,
        ]);

        ProcessProductImportJob::dispatch($import->id);

        return back()->with('import_id', $import->id);
    }
}
