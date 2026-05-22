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
use PhpOffice\PhpSpreadsheet\NamedRange;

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

                $this->buildDataSheet($workbook);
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
            ->select('sku_code', 'warehouse_sku', 'price', 'cost_price')
            ->orderBy('sku_code')
            ->get()
            ->map(fn ($sku) => [
                $sku->sku_code,
                $sku->warehouse_sku ?? '',
                (float) $sku->price,
                $sku->cost_price !== null ? (float) $sku->cost_price : '',
            ])
            ->toArray();
    }

    // ─────────────────────────────────────────────────────────────────
    // Hidden DATA sheet — sku_code + warehouse_sku + current prices
    // ─────────────────────────────────────────────────────────────────

    private function buildDataSheet(Spreadsheet $workbook): void
    {
        $dataSheet = new Worksheet($workbook, 'DATA');
        $workbook->addSheet($dataSheet);
        $dataSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $dataSheet->setCellValue('A1', 'sku_code');
        $dataSheet->setCellValue('B1', 'warehouse_sku');
        $dataSheet->setCellValue('C1', 'price');
        $dataSheet->setCellValue('D1', 'cost_price');

        $row = 2;
        foreach ($this->skuData as $data) {
            $dataSheet->setCellValue("A{$row}", $data[0]);
            $dataSheet->setCellValue("B{$row}", $data[1]);
            $dataSheet->setCellValue("C{$row}", $data[2]);
            $dataSheet->setCellValue("D{$row}", $data[3]);
            $row++;
        }

        // Named range for dropdown validation
        $lastDataRow = max(2, $row - 1);
        $workbook->addNamedRange(
            new NamedRange('KodeSku', $dataSheet, "\$A\$2:\$A\${$lastDataRow}")
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // Template sheet
    //
    // Column layout:
    //   A = sku_code          — dropdown from DATA sheet
    //   B = warehouse_sku     — VLOOKUP (auto-fill, read-only)
    //   C = current_price     — VLOOKUP (auto-fill, read-only)
    //   D = current_cost_price — VLOOKUP (auto-fill, read-only)
    //   E = price             — user fills (new price)
    //   F = cost_price        — user fills (new cost price, optional)
    // ─────────────────────────────────────────────────────────────────

    private function buildTemplateSheet(Worksheet $sheet): void
    {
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

        // VLOOKUP formulas for auto-filled columns
        // B=warehouse_sku (col 2), C=price (col 3), D=cost_price (col 4) from DATA
        $vlookupCols = ['B' => 2, 'C' => 3, 'D' => 4];
        for ($row = 2; $row <= 201; $row++) {
            foreach ($vlookupCols as $col => $colIndex) {
                $sheet->setCellValue(
                    "{$col}{$row}",
                    "=IFERROR(VLOOKUP(\$A{$row},DATA!\$A:\$D,{$colIndex},0),\"\")"
                );
            }
        }

        // Dropdown validation on A2:A201 using KodeSku named range
        $validation = $sheet->getDataValidation('A2:A201');
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(false); // false = show the dropdown arrow
        $validation->setShowInputMessage(false);
        $validation->setShowErrorMessage(false);
        $validation->setFormula1('KodeSku');

        // ── Styles ──────────────────────────────────────────────────

        // Header row
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // sku_code — yellow, indicates dropdown
        $sheet->getStyle('A2:A201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            'font' => ['bold' => true],
        ]);

        // VLOOKUP columns B, C, D — grey + italic (visually read-only)
        $sheet->getStyle('B2:D201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
            'font' => ['color' => ['rgb' => '6B7280'], 'italic' => true],
        ]);

        // New price / cost_price columns — light green, user input
        $sheet->getStyle('E2:F201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
            'font' => ['bold' => true],
        ]);

        // Number format for price columns
        $sheet->getStyle('C2:F201')
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        // ── Column widths ────────────────────────────────────────────

        $widths = [
            'A' => 35, 'B' => 22, 'C' => 18, 'D' => 22, 'E' => 18, 'F' => 18,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Freeze row 1 + columns A-D so price input columns stay visible while scrolling
        $sheet->freezePane('E2');
    }
}
