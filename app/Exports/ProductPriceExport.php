<?php

namespace App\Exports;

use App\Models\ProductSku;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class ProductPriceExport implements WithEvents, WithTitle
{
    private array $skuData = [];

    public function __construct()
    {
        $this->skuData = $this->loadSkuData();
    }

    public function title(): string
    {
        return 'Template Harga';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet    = $event->sheet->getDelegate();
                $workbook = $sheet->getParent();

                $this->buildReferensiSheet($workbook);
                $this->buildTemplateSheet($sheet);

                $workbook->setActiveSheetIndex(0);
            },
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // Data loading
    // ─────────────────────────────────────────────────────────────────

    private function loadSkuData(): array
    {
        return ProductSku::query()
            ->with('product:id,name')
            ->select('sku_code', 'warehouse_sku', 'price', 'cost_price', 'product_id')
            ->orderBy('sku_code')
            ->get()
            ->map(fn ($sku) => [
                'code'       => $sku->sku_code,
                'warehouse'  => $sku->warehouse_sku ?? '',
                'price'      => (float) $sku->price,
                'cost_price' => $sku->cost_price !== null ? (float) $sku->cost_price : '',
                'name'       => $sku->product?->name ?? '',
            ])
            ->toArray();
    }

    // ─────────────────────────────────────────────────────────────────
    // Referensi sheet — visible, searchable with Ctrl+F
    // ─────────────────────────────────────────────────────────────────

    private function buildReferensiSheet(Spreadsheet $workbook): void
    {
        $ref = new Worksheet($workbook, 'Referensi SKU');
        $workbook->addSheet($ref);

        // Instructions
        $ref->mergeCells('A1:C1');
        $ref->setCellValue('A1', '🔍 Gunakan Ctrl+F untuk mencari SKU, lalu salin ke sheet Template Harga');
        $ref->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => '065F46']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $ref->getRowDimension(1)->setRowHeight(22);

        // Header
        $ref->setCellValue('A2', 'sku_code');
        $ref->setCellValue('B2', 'nama_produk');
        $ref->setCellValue('C2', 'harga_saat_ini');
        $ref->getStyle('A2:C2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Data rows
        $row = 3;
        foreach ($this->skuData as $sku) {
            $ref->setCellValue("A{$row}", $sku['code']);
            $ref->setCellValue("B{$row}", $sku['name']);
            $ref->setCellValue("C{$row}", $sku['price']);
            if ($row % 2 === 0) {
                $ref->getStyle("A{$row}:C{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
                ]);
            }
            $row++;
        }

        $ref->getColumnDimension('A')->setWidth(35);
        $ref->getColumnDimension('B')->setWidth(45);
        $ref->getColumnDimension('C')->setWidth(18);
        $ref->getStyle('C3:C' . max(3, $row - 1))
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER);
        $ref->freezePane('A3');
    }

    // ─────────────────────────────────────────────────────────────────
    // Template sheet
    //
    // Columns A–F: template input
    // Columns H–K: hidden reference list for dropdown
    // ─────────────────────────────────────────────────────────────────

    private function buildTemplateSheet(Worksheet $sheet): void
    {
        // ── Hidden reference data (same-sheet, columns H–K) ──────────
        $sheet->setCellValue('H1', '_sku_code');
        $sheet->setCellValue('I1', '_warehouse_sku');
        $sheet->setCellValue('J1', '_price');
        $sheet->setCellValue('K1', '_cost_price');

        $dataRow = 2;
        foreach ($this->skuData as $sku) {
            $sheet->setCellValue("H{$dataRow}", $sku['code']);
            $sheet->setCellValue("I{$dataRow}", $sku['warehouse']);
            $sheet->setCellValue("J{$dataRow}", $sku['price']);
            $sheet->setCellValue("K{$dataRow}", $sku['cost_price']);
            $dataRow++;
        }
        // Excel hides the ▼ arrow when the validation list is empty.
        if ($dataRow === 2) {
            $sheet->setCellValue('H2', '(Belum ada SKU)');
            $dataRow = 3;
        }
        $lastDataRow = max(2, $dataRow - 1);

        // ── Template headers ──────────────────────────────────────────
        $headers = [
            'A' => 'sku_code',
            'B' => 'warehouse_sku',
            'C' => 'current_price',
            'D' => 'current_cost_price',
            'E' => 'price',
            'F' => 'cost_price',
        ];
        foreach ($headers as $col => $header) {
            $sheet->setCellValue("{$col}1", $header);
        }

        // ── VLOOKUP for auto-filled columns ───────────────────────────
        $vlookupCols = ['B' => 2, 'C' => 3, 'D' => 4];
        for ($row = 2; $row <= 201; $row++) {
            foreach ($vlookupCols as $col => $colIndex) {
                $sheet->setCellValue(
                    "{$col}{$row}",
                    "=IFERROR(VLOOKUP(\$A{$row},\$H:\$K,{$colIndex},0),\"\")"
                );
            }
        }

        // ── Dropdown A2:A201 — same-sheet reference ───────────────────
        $validation = $sheet->getDataValidation('A2:A201');
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle('Pilih Kode SKU');
        $validation->setPrompt("Klik ▼ untuk pilih dari daftar.\nAtau buka sheet 'Referensi SKU' → Ctrl+F untuk mencari.");
        $validation->setShowErrorMessage(false);
        $validation->setFormula1("\$H\$2:\$H\${$lastDataRow}");

        // ── Styles ────────────────────────────────────────────────────
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A2:A201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            'font' => ['bold' => true],
        ]);

        $sheet->getStyle('B2:D201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
            'font' => ['color' => ['rgb' => '6B7280'], 'italic' => true],
        ]);

        $sheet->getStyle('E2:F201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
            'font' => ['bold' => true],
        ]);

        $sheet->getStyle('C2:F201')
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        // ── Column widths ─────────────────────────────────────────────
        $widths = [
            'A' => 35, 'B' => 22, 'C' => 18, 'D' => 22, 'E' => 18, 'F' => 18,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Hide reference columns G–K
        foreach (['G', 'H', 'I', 'J', 'K'] as $col) {
            $sheet->getColumnDimension($col)->setVisible(false);
        }

        $sheet->freezePane('E2');
    }
}
