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
    // Data loading — only products with an online_code
    // ─────────────────────────────────────────────────────────────────

    private function loadProductData(): array
    {
        return Product::query()
            ->select('id', 'online_code', 'name')
            ->whereNotNull('online_code')
            ->where('online_code', '!=', '')
            ->orderBy('online_code')
            ->get()
            ->map(function (Product $p) {
                $firstSku = ProductSku::with('attributeValues.attribute')
                    ->where('product_id', $p->id)
                    ->first();

                $names = $firstSku
                    ? $firstSku->attributeValues->map(fn ($av) => $av->attribute->name)->take(4)->toArray()
                    : [];

                return [
                    // Combined value shown in dropdown — user can search by code OR name
                    'combined' => $p->online_code . ' | ' . $p->name,
                    'code'     => $p->online_code,
                    'name'     => $p->name,
                    'attr1'    => $names[0] ?? '',
                    'attr2'    => $names[1] ?? '',
                    'attr3'    => $names[2] ?? '',
                    'attr4'    => $names[3] ?? '',
                ];
            })
            ->toArray();
    }

    // ─────────────────────────────────────────────────────────────────
    // Referensi sheet
    // ─────────────────────────────────────────────────────────────────

    private function buildReferensiSheet(Spreadsheet $workbook): void
    {
        $ref = new Worksheet($workbook, 'Referensi Produk');
        $workbook->addSheet($ref);

        $ref->mergeCells('A1:C1');
        $ref->setCellValue('A1', '🔍 Gunakan Ctrl+F untuk mencari kode atau nama produk');
        $ref->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => '1E40AF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'DBEAFE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $ref->getRowDimension(1)->setRowHeight(22);

        $ref->setCellValue('A2', 'online_code');
        $ref->setCellValue('B2', 'nama_produk');
        $ref->getStyle('A2:B2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = 3;
        foreach ($this->productData as $p) {
            $ref->setCellValue("A{$row}", $p['code']);
            $ref->setCellValue("B{$row}", $p['name']);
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
    // Col A  : online_code  — dropdown shows "CODE | Nama" combined
    //                         so user can search by code OR by name
    // Col B  : nama_produk  — VLOOKUP auto-fill (read-only)
    // Col C  : warehouse_sku
    // Col D  : price
    // Col E  : stock  … and so on
    //
    // Hidden ref S–Y:
    //   S = combined "CODE | Name"  (dropdown source)
    //   T = online_code             (extract for VLOOKUP)
    //   U = nama_produk
    //   V = attr_1_name
    //   W = attr_2_name
    //   X = attr_3_name
    //   Y = attr_4_name
    // ─────────────────────────────────────────────────────────────────

    private function buildTemplateSheet(Worksheet $sheet): void
    {
        // ── Hidden reference data ─────────────────────────────────────
        $sheet->setCellValue('S1', '_combined');
        $sheet->setCellValue('T1', '_online_code');
        $sheet->setCellValue('U1', '_nama_produk');
        $sheet->setCellValue('V1', '_attr_1');
        $sheet->setCellValue('W1', '_attr_2');
        $sheet->setCellValue('X1', '_attr_3');
        $sheet->setCellValue('Y1', '_attr_4');

        $dataRow = 2;
        foreach ($this->productData as $p) {
            $sheet->setCellValue("S{$dataRow}", $p['combined']);
            $sheet->setCellValue("T{$dataRow}", $p['code']);
            $sheet->setCellValue("U{$dataRow}", $p['name']);
            $sheet->setCellValue("V{$dataRow}", $p['attr1']);
            $sheet->setCellValue("W{$dataRow}", $p['attr2']);
            $sheet->setCellValue("X{$dataRow}", $p['attr3']);
            $sheet->setCellValue("Y{$dataRow}", $p['attr4']);
            $dataRow++;
        }
        if ($dataRow === 2) {
            $sheet->setCellValue('S2', '(Belum ada produk)');
            $dataRow = 3;
        }
        $lastDataRow = max(2, $dataRow - 1);

        // ── Template headers ──────────────────────────────────────────
        $headers = [
            'A' => 'online_code',
            'B' => 'nama_produk',
            'C' => 'warehouse_sku',
            'D' => 'price',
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

        $sheet->getComment('A1')->getText()->createTextRun(
            "💡 Klik dropdown ▼ untuk pilih produk.\nBisa cari lewat kode online ATAU nama produk — keduanya tampil dalam satu pilihan."
        );

        // ── VLOOKUP formulas ─────────────────────────────────────────
        // Col A stores "CODE | Name" → look it up in S:Y
        // S=1(combined), T=2(code), U=3(name), V=4, W=5, X=6, Y=7
        $vlookupCols = ['B' => 3, 'J' => 4, 'L' => 5, 'N' => 6, 'P' => 7];
        for ($row = 2; $row <= 201; $row++) {
            foreach ($vlookupCols as $col => $colIndex) {
                $sheet->setCellValue(
                    "{$col}{$row}",
                    "=IFERROR(VLOOKUP(\$A{$row},\$S:\$Y,{$colIndex},0),\"\")"
                );
            }
        }

        // ── Dropdown on A2:A201 — combined "CODE | Name" list ─────────
        $validation = $sheet->getDataValidation('A2:A201');
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle('Pilih Produk');
        $validation->setPrompt("Klik ▼ — ketik kode atau nama untuk mencari.");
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

        $sheet->getStyle('B2:B201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
            'font' => ['color' => ['rgb' => '374151'], 'italic' => true],
        ]);

        foreach (['J', 'L', 'N', 'P'] as $col) {
            $sheet->getStyle("{$col}2:{$col}201")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
                'font' => ['color' => ['rgb' => '6B7280'], 'italic' => true],
            ]);
        }

        $sheet->getStyle('D2:D201')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
        ]);
        $sheet->getStyle('D2:D201')
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        // ── Column widths ─────────────────────────────────────────────
        $widths = [
            'A' => 40, 'B' => 35, 'C' => 22,
            'D' => 15, 'E' => 10, 'F' => 10, 'G' => 10, 'H' => 10, 'I' => 10,
            'J' => 22, 'K' => 20, 'L' => 22, 'M' => 20,
            'N' => 22, 'O' => 20, 'P' => 22, 'Q' => 20,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Hide reference columns R–Y
        foreach (['R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y'] as $col) {
            $sheet->getColumnDimension($col)->setVisible(false);
        }

        $sheet->freezePane('C2');
    }
}
