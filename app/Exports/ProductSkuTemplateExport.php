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

                $this->buildReferensiSheet($workbook);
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
            ->select('id', 'product_code', 'name')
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
                    'code'  => $p->product_code,
                    'name'  => $p->name,
                    'attr1' => $names[0] ?? '',
                    'attr2' => $names[1] ?? '',
                    'attr3' => $names[2] ?? '',
                    'attr4' => $names[3] ?? '',
                ];
            })
            ->toArray();
    }

    // ─────────────────────────────────────────────────────────────────
    // Referensi sheet — visible, searchable with Ctrl+F
    // ─────────────────────────────────────────────────────────────────

    private function buildReferensiSheet(Spreadsheet $workbook): void
    {
        $ref = new Worksheet($workbook, 'Referensi Produk');
        $workbook->addSheet($ref);

        // Instructions
        $ref->mergeCells('A1:C1');
        $ref->setCellValue('A1', '🔍 Gunakan Ctrl+F untuk mencari kode produk, lalu salin ke sheet Template SKU');
        $ref->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => '1E40AF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'DBEAFE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $ref->getRowDimension(1)->setRowHeight(22);

        // Header
        $ref->setCellValue('A2', 'product_code');
        $ref->setCellValue('B2', 'nama_produk');
        $ref->getStyle('A2:B2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Data rows
        $row = 3;
        foreach ($this->productData as $p) {
            $ref->setCellValue("A{$row}", $p['code']);
            $ref->setCellValue("B{$row}", $p['name']);
            // Alternate row shading
            if ($row % 2 === 0) {
                $ref->getStyle("A{$row}:B{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
                ]);
            }
            $row++;
        }

        $ref->getColumnDimension('A')->setWidth(25);
        $ref->getColumnDimension('B')->setWidth(45);
        $ref->freezePane('A3');
    }

    // ─────────────────────────────────────────────────────────────────
    // Template SKU sheet
    //
    // Columns A–Q: template input
    // Columns S–W: hidden reference list for dropdown validation
    // ─────────────────────────────────────────────────────────────────

    private function buildTemplateSheet(Worksheet $sheet): void
    {
        // ── Hidden reference data (same-sheet, columns S–W) ───────────
        $sheet->setCellValue('S1', '_product_code');
        $sheet->setCellValue('T1', '_attr_1');
        $sheet->setCellValue('U1', '_attr_2');
        $sheet->setCellValue('V1', '_attr_3');
        $sheet->setCellValue('W1', '_attr_4');

        $dataRow = 2;
        foreach ($this->productData as $p) {
            $sheet->setCellValue("S{$dataRow}", $p['code']);
            $sheet->setCellValue("T{$dataRow}", $p['attr1']);
            $sheet->setCellValue("U{$dataRow}", $p['attr2']);
            $sheet->setCellValue("V{$dataRow}", $p['attr3']);
            $sheet->setCellValue("W{$dataRow}", $p['attr4']);
            $dataRow++;
        }
        // Excel hides the ▼ arrow when the validation list is empty.
        // Insert a placeholder row so the arrow always appears.
        if ($dataRow === 2) {
            $sheet->setCellValue('S2', '(Belum ada produk)');
            $dataRow = 3;
        }
        $lastDataRow = max(2, $dataRow - 1);

        // ── Template headers ──────────────────────────────────────────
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

        // Instruction in row 1 area (merged hint above column A)
        $sheet->getComment('A1')->getText()->createTextRun(
            "💡 Tip: Klik dropdown ▼ untuk pilih kode produk.\nAtau buka sheet 'Referensi Produk' dan Ctrl+F untuk mencari nama produk."
        );

        // ── VLOOKUP formulas for attribute name columns ───────────────
        $vlookupCols = ['J' => 2, 'L' => 3, 'N' => 4, 'P' => 5];
        for ($row = 2; $row <= 201; $row++) {
            foreach ($vlookupCols as $col => $colIndex) {
                $sheet->setCellValue(
                    "{$col}{$row}",
                    "=IFERROR(VLOOKUP(\$A{$row},\$S:\$W,{$colIndex},0),\"\")"
                );
            }
        }

        // ── Dropdown on A2:A201 — same-sheet absolute reference ───────
        $validation = $sheet->getDataValidation('A2:A201');
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle('Pilih Kode Produk');
        $validation->setPrompt("Klik ▼ untuk pilih dari daftar.\nAtau buka sheet 'Referensi Produk' → Ctrl+F untuk mencari.");
        $validation->setShowErrorMessage(false);
        $validation->setFormula1("\$S\$2:\$S\${$lastDataRow}");

        // ── Styles ────────────────────────────────────────────────────
        $sheet->getStyle('A1:Q1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A2:A201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            'font' => ['bold' => true],
        ]);

        foreach (['J', 'L', 'N', 'P'] as $col) {
            $sheet->getStyle("{$col}2:{$col}201")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
                'font' => ['color' => ['rgb' => '6B7280'], 'italic' => true],
            ]);
        }

        $sheet->getStyle('C2:D201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
        ]);
        $sheet->getStyle('C2:D201')
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        // ── Column widths ─────────────────────────────────────────────
        $widths = [
            'A' => 18, 'B' => 22, 'C' => 15, 'D' => 15,
            'E' => 10, 'F' => 10, 'G' => 10, 'H' => 10, 'I' => 10,
            'J' => 22, 'K' => 20, 'L' => 22, 'M' => 20,
            'N' => 22, 'O' => 20, 'P' => 22, 'Q' => 20,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Hide reference columns R–W
        foreach (['R', 'S', 'T', 'U', 'V', 'W'] as $col) {
            $sheet->getColumnDimension($col)->setVisible(false);
        }

        $sheet->freezePane('B2');
    }
}
