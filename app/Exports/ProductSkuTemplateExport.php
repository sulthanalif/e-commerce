<?php

namespace App\Exports;

use App\Models\Product;
use App\Models\ProductSku;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ProductSkuTemplateExport implements WithEvents, WithTitle
{
    /** @var array<int, array> Each element is one spreadsheet row */
    private array $rows = [];

    public function __construct()
    {
        $this->rows = $this->buildRows();
    }

    public function title(): string
    {
        return 'Template SKU';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => fn (AfterSheet $e) => $this->buildSheet($e->sheet->getDelegate()),
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // Build flat row list:
    //   • Products with NO skus  → 1 blank row (just code + name)
    //   • Products WITH skus     → 1 row per existing SKU (all data)
    // No-SKU products listed first so they stand out.
    // ─────────────────────────────────────────────────────────────────

    private function buildRows(): array
    {
        $products = Product::query()
            ->select('id', 'online_code', 'name', 'attribute_names')
            ->whereNotNull('online_code')
            ->where('online_code', '!=', '')
            ->with(['skus.attributeValues.attribute'])
            ->withCount('skus')
            ->orderByRaw('skus_count ASC')
            ->orderBy('name')
            ->get();

        $rows = [];

        foreach ($products as $product) {
            if ($product->skus->isEmpty()) {
                // Pre-fill attribute name hints from stored attribute_names (set during parent import)
                $storedAttrs = $product->attribute_names ?? [];
                $rows[] = [
                    'sku_code'          => '',
                    'online_code'       => $product->online_code,
                    'nama_produk'       => $product->name,
                    'warehouse_sku'     => '',
                    'price'             => '',
                    'stock'             => '',
                    'weight'            => '',
                    'length'            => '',
                    'width'             => '',
                    'height'            => '',
                    'attribute_1_name'  => $storedAttrs[0] ?? '',
                    'attribute_1_value' => '',
                    'attribute_2_name'  => $storedAttrs[1] ?? '',
                    'attribute_2_value' => '',
                    'attribute_3_name'  => $storedAttrs[2] ?? '',
                    'attribute_3_value' => '',
                    'attribute_4_name'  => $storedAttrs[3] ?? '',
                    'attribute_4_value' => '',
                    '_is_new' => true,
                ];
                continue;
            }

            foreach ($product->skus as $sku) {
                $attrs = $sku->attributeValues
                    ->map(fn ($av) => ['name' => $av->attribute->name, 'value' => $av->value])
                    ->values();

                $rows[] = [
                    'sku_code'          => $sku->sku_code,
                    'online_code'       => $product->online_code,
                    'nama_produk'       => $product->name,
                    'warehouse_sku'     => $sku->warehouse_sku ?? '',
                    'price'             => $sku->price,
                    'stock'             => $sku->stock,
                    'weight'            => $sku->weight,
                    'length'            => $sku->length ?? '',
                    'width'             => $sku->width  ?? '',
                    'height'            => $sku->height ?? '',
                    'attribute_1_name'  => $attrs[0]['name']  ?? '',
                    'attribute_1_value' => $attrs[0]['value'] ?? '',
                    'attribute_2_name'  => $attrs[1]['name']  ?? '',
                    'attribute_2_value' => $attrs[1]['value'] ?? '',
                    'attribute_3_name'  => $attrs[2]['name']  ?? '',
                    'attribute_3_value' => $attrs[2]['value'] ?? '',
                    'attribute_4_name'  => $attrs[3]['name']  ?? '',
                    'attribute_4_value' => $attrs[3]['value'] ?? '',
                    '_is_new' => false,
                ];
            }
        }

        return $rows;
    }

    // ─────────────────────────────────────────────────────────────────
    // Columns
    //
    // Read-only (grey):
    //   A  sku_code       — blank = new SKU, filled = update existing
    //   B  online_code
    //   C  nama_produk
    //
    // User edits:
    //   D  warehouse_sku
    //   E  price
    //   F  stock
    //   G  weight
    //   H  length          (optional)
    //   I  width           (optional)
    //   J  height          (optional)
    //   K  attribute_1_name
    //   L  attribute_1_value
    //   M  attribute_2_name
    //   N  attribute_2_value
    //   O  attribute_3_name
    //   P  attribute_3_value
    //   Q  attribute_4_name
    //   R  attribute_4_value
    // ─────────────────────────────────────────────────────────────────

    private function buildSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $headers = [
            'A' => 'sku_code',
            'B' => 'online_code',
            'C' => 'nama_produk',
            'D' => 'warehouse_sku',
            'E' => 'price',
            'F' => 'stock',
            'G' => 'weight',
            'H' => 'length',
            'I' => 'width',
            'J' => 'height',
            'K' => 'attribute_1_name',
            'L' => 'attribute_1_value',
            'M' => 'attribute_2_name',
            'N' => 'attribute_2_value',
            'O' => 'attribute_3_name',
            'P' => 'attribute_3_value',
            'Q' => 'attribute_4_name',
            'R' => 'attribute_4_value',
        ];

        // ── Header row ────────────────────────────────────────────────
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}1", $label);
        }
        $sheet->getStyle('A1:R1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $sheet->getComment('A1')->getText()->createTextRun(
            "sku_code diisi otomatis untuk SKU yang sudah ada → import akan UPDATE.\n" .
            "Baris baru (sku_code kosong) → import akan CREATE SKU baru.\n" .
            "Baris yang kolom E/F/G (price/stock/weight) kosong akan dilewati."
        );

        // ── Data rows ─────────────────────────────────────────────────
        $excelRow = 2;
        foreach ($this->rows as $data) {
            $isNew = $data['_is_new'];

            $sheet->setCellValue("A{$excelRow}", $data['sku_code']);
            $sheet->setCellValue("B{$excelRow}", $data['online_code']);
            $sheet->setCellValue("C{$excelRow}", $data['nama_produk']);
            $sheet->setCellValue("D{$excelRow}", $data['warehouse_sku']);
            $sheet->setCellValue("E{$excelRow}", $data['price']);
            $sheet->setCellValue("F{$excelRow}", $data['stock']);
            $sheet->setCellValue("G{$excelRow}", $data['weight']);
            $sheet->setCellValue("H{$excelRow}", $data['length']);
            $sheet->setCellValue("I{$excelRow}", $data['width']);
            $sheet->setCellValue("J{$excelRow}", $data['height']);
            $sheet->setCellValue("K{$excelRow}", $data['attribute_1_name']);
            $sheet->setCellValue("L{$excelRow}", $data['attribute_1_value']);
            $sheet->setCellValue("M{$excelRow}", $data['attribute_2_name']);
            $sheet->setCellValue("N{$excelRow}", $data['attribute_2_value']);
            $sheet->setCellValue("O{$excelRow}", $data['attribute_3_name']);
            $sheet->setCellValue("P{$excelRow}", $data['attribute_3_value']);
            $sheet->setCellValue("Q{$excelRow}", $data['attribute_4_name']);
            $sheet->setCellValue("R{$excelRow}", $data['attribute_4_value']);

            // Read-only columns A–C: always grey
            $sheet->getStyle("A{$excelRow}:C{$excelRow}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E5E7EB']],
                'font' => ['color' => ['rgb' => '6B7280']],
            ]);

            if ($isNew) {
                // New product row: highlight input area to draw attention
                $sheet->getStyle("D{$excelRow}:R{$excelRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFFBEB']],
                ]);
            }

            // Price: number format
            $sheet->getStyle("E{$excelRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);

            $excelRow++;
        }

        $lastRow = max($excelRow - 1, 2);

        // ── Border ────────────────────────────────────────────────────
        $sheet->getStyle("A1:R{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'D1D5DB'],
                ],
            ],
        ]);

        // ── Column widths ─────────────────────────────────────────────
        $widths = [
            'A' => 28, 'B' => 16, 'C' => 36,
            'D' => 22, 'E' => 14, 'F' => 10, 'G' => 10, 'H' => 10, 'I' => 10, 'J' => 10,
            'K' => 20, 'L' => 18, 'M' => 20, 'N' => 18,
            'O' => 20, 'P' => 18, 'Q' => 20, 'R' => 18,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('D2');
    }
}
