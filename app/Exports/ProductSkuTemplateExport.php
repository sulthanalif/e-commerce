<?php

namespace App\Exports;

use App\Models\Product;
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

class ProductSkuTemplateExport implements WithEvents, WithTitle
{
    private array $productData = [];

    public function __construct()
    {
        $this->productData = $this->loadProductData();
    }

    public function title(): string
    {
        return 'Template SKU';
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

    private function loadProductData(): array
    {
        return Product::query()
            ->select('id', 'product_code')
            ->orderBy('product_code')
            ->get()
            ->map(function (Product $p) {
                $firstSku = ProductSku::with('attributeValues.attribute')
                    ->where('product_id', $p->id)
                    ->first();

                $names = $firstSku
                    ? $firstSku->attributeValues->map(fn ($av) => $av->attribute->name)->take(4)->toArray()
                    : [];

                return [
                    $p->product_code,
                    $names[0] ?? '',
                    $names[1] ?? '',
                    $names[2] ?? '',
                    $names[3] ?? '',
                ];
            })
            ->toArray();
    }

    // ─────────────────────────────────────────────────────────────────
    // Hidden DATA sheet — product codes + attribute names for VLOOKUP
    // ─────────────────────────────────────────────────────────────────

    private function buildDataSheet(Spreadsheet $workbook): void
    {
        $dataSheet = new Worksheet($workbook, 'DATA');
        $workbook->addSheet($dataSheet);
        $dataSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $dataSheet->setCellValue('A1', 'product_code');
        $dataSheet->setCellValue('B1', 'attr_1_name');
        $dataSheet->setCellValue('C1', 'attr_2_name');
        $dataSheet->setCellValue('D1', 'attr_3_name');
        $dataSheet->setCellValue('E1', 'attr_4_name');

        $row = 2;
        foreach ($this->productData as $data) {
            $dataSheet->setCellValue("A{$row}", $data[0]);
            $dataSheet->setCellValue("B{$row}", $data[1]);
            $dataSheet->setCellValue("C{$row}", $data[2]);
            $dataSheet->setCellValue("D{$row}", $data[3]);
            $dataSheet->setCellValue("E{$row}", $data[4]);
            $row++;
        }

        // Named range for dropdown validation (at least row 2 even if no products)
        $lastDataRow = max(2, $row - 1);
        $workbook->addNamedRange(
            new NamedRange('KodeProduk', $dataSheet, "\$A\$2:\$A\${$lastDataRow}")
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // Template SKU sheet
    //
    // Column layout (attributes at far right to avoid blank middle gaps):
    //   A = product_code        — dropdown from DATA sheet
    //   B = warehouse_sku
    //   C = price
    //   D = cost_price
    //   E = stock
    //   F = weight
    //   G = length
    //   H = width
    //   I = height
    //   J = attribute_1_name   — VLOOKUP (auto-fill, read-only)
    //   K = attribute_1_value  — user input
    //   L = attribute_2_name   — VLOOKUP (auto-fill, read-only)
    //   M = attribute_2_value  — user input
    //   N = attribute_3_name   — VLOOKUP (auto-fill, read-only)
    //   O = attribute_3_value  — user input
    //   P = attribute_4_name   — VLOOKUP (auto-fill, read-only)
    //   Q = attribute_4_value  — user input
    // ─────────────────────────────────────────────────────────────────

    private function buildTemplateSheet(Worksheet $sheet): void
    {
        $headers = [
            'A' => 'product_code',
            'B' => 'warehouse_sku',
            'C' => 'price',
            'D' => 'cost_price',
            'E' => 'stock',
            'F' => 'weight',
            'G' => 'length',
            'H' => 'width',
            'I' => 'height',
            'J' => 'attribute_1_name',
            'K' => 'attribute_1_value',
            'L' => 'attribute_2_name',
            'M' => 'attribute_2_value',
            'N' => 'attribute_3_name',
            'O' => 'attribute_3_value',
            'P' => 'attribute_4_name',
            'Q' => 'attribute_4_value',
        ];

        foreach ($headers as $col => $header) {
            $sheet->setCellValue("{$col}1", $header);
        }

        // Rows 2-201: VLOOKUP formulas for attribute name columns
        // Column index in DATA sheet: J→2, L→3, N→4, P→5
        $vlookupCols = ['J' => 2, 'L' => 3, 'N' => 4, 'P' => 5];
        for ($row = 2; $row <= 201; $row++) {
            foreach ($vlookupCols as $col => $colIndex) {
                $sheet->setCellValue(
                    "{$col}{$row}",
                    "=IFERROR(VLOOKUP(\$A{$row},DATA!\$A:\$E,{$colIndex},0),\"\")"
                );
            }
        }

        // Dropdown validation on A2:A201 using KodeProduk named range
        $validation = $sheet->getDataValidation('A2:A201');
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(false); // false = show the dropdown arrow
        $validation->setShowInputMessage(false);
        $validation->setShowErrorMessage(false);
        $validation->setFormula1('KodeProduk');

        // ── Styles ──────────────────────────────────────────────────

        // Header row
        $sheet->getStyle('A1:Q1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // product_code — yellow, indicates dropdown
        $sheet->getStyle('A2:A201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            'font' => ['bold' => true],
        ]);

        // Attribute name columns — grey + italic (visually read-only)
        foreach (['J', 'L', 'N', 'P'] as $col) {
            $sheet->getStyle("{$col}2:{$col}201")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
                'font' => ['color' => ['rgb' => '6B7280'], 'italic' => true],
            ]);
        }

        // price / cost_price — light green + number format
        $sheet->getStyle('C2:D201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
        ]);
        $sheet->getStyle('C2:D201')
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        // ── Column widths ────────────────────────────────────────────

        $widths = [
            'A' => 18, 'B' => 22, 'C' => 15, 'D' => 15,
            'E' => 10, 'F' => 10, 'G' => 10, 'H' => 10, 'I' => 10,
            'J' => 22, 'K' => 20, 'L' => 22, 'M' => 20,
            'N' => 22, 'O' => 20, 'P' => 22, 'Q' => 20,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Freeze row 1 + column A so headers and product_code stay visible
        $sheet->freezePane('B2');
    }
}
