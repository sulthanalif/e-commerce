<?php

namespace App\Exports;

use App\Models\Brand;
use App\Models\Category;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class ProductCombinedTemplateExport implements WithEvents, WithTitle
{
    private array $categories = [];
    private array $brands     = [];

    public function __construct()
    {
        $this->categories = Category::orderBy('name')->pluck('name')->toArray() ?: ['(Belum ada kategori)'];
        $this->brands     = Brand::orderBy('name')->pluck('name')->toArray()    ?: ['(Belum ada brand)'];
    }

    public function title(): string { return 'Template Produk + SKU'; }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $e) => $this->buildSheet($e->sheet->getDelegate())];
    }

    private function buildSheet(Worksheet $sheet): void
    {
        // ── Hidden reference columns for dropdowns ───────────────────
        // AB = category list, AC = brand list
        $sheet->setCellValue('AB1', '_kategori');
        $sheet->setCellValue('AC1', '_brand');
        foreach ($this->categories as $i => $v) $sheet->setCellValue('AB' . ($i + 2), $v);
        foreach ($this->brands     as $i => $v) $sheet->setCellValue('AC' . ($i + 2), $v);
        $lastCat   = max(2, count($this->categories) + 1);
        $lastBrand = max(2, count($this->brands) + 1);

        // ── Headers ──────────────────────────────────────────────────
        // PARENT cols A–K  |  SKU cols L–Z (no sku_code / online_code — auto-generated)
        $headers = [
            // parent
            'A' => 'product_code',       // user's own store code (optional; groups multi-SKU rows)
            'B' => 'name',               // REQUIRED
            'C' => 'category',           // REQUIRED, dropdown
            'D' => 'brand',              // optional, dropdown
            'E' => 'short_description',
            'F' => 'description',
            'G' => 'warranty',
            'H' => 'tags',
            'I' => 'is_active',
            'J' => 'attribute_names',    // comma-separated hint e.g. "Warna,RAM"
            'K' => 'image_urls',         // comma-separated URLs
            // SKU
            'L' => 'warehouse_sku',
            'M' => 'price',              // REQUIRED for SKU
            'N' => 'stock',
            'O' => 'weight',
            'P' => 'length',
            'Q' => 'width',
            'R' => 'height',
            'S' => 'attribute_1_name',
            'T' => 'attribute_1_value',
            'U' => 'attribute_2_name',
            'V' => 'attribute_2_value',
            'W' => 'attribute_3_name',
            'X' => 'attribute_3_value',
            'Y' => 'attribute_4_name',
            'Z' => 'attribute_4_value',
        ];

        foreach ($headers as $col => $label) $sheet->setCellValue("{$col}1", $label);

        // ── Example rows ─────────────────────────────────────────────
        // Product with 2 SKU variants (same product_code → grouped)
        $cat   = $this->categories[0] ?? 'Laptop';
        $brand = $this->brands[0]     ?? 'ASUS';

        // Row 2 – first variant
        $sheet->fromArray([
            'GPU-001', 'ROG Strix RTX 4090', $cat, $brand,
            'Kartu grafis flagship', 'Deskripsi lengkap produk.', '36 Bulan', 'gaming,nvidia',
            '1', 'Warna', 'https://img.example.com/1.jpg',
            '', '25000000', '10', '1200', '35', '15', '5',
            'Warna', 'Hitam', '', '', '', '', '', '',
        ], null, 'A2');

        // Row 3 – second variant (same product, different color)
        $sheet->fromArray([
            'GPU-001', 'ROG Strix RTX 4090', $cat, $brand,
            '', '', '', '', '1', '', '',
            '', '25000000', '8', '1200', '', '', '',
            'Warna', 'Putih', '', '', '', '', '', '',
        ], null, 'A3');

        // ── Styles: header row ────────────────────────────────────────
        // Parent header (A–K) = dark blue, SKU header (L–Z) = dark orange
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('L1:Z1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Example rows: light blue background
        $sheet->getStyle('A2:Z3')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
        ]);

        // Dropdown columns: light yellow
        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2:{$col}201")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            ]);
        }
        // Restore example rows from yellow override
        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2:{$col}3")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
            ]);
        }

        // ── Dropdowns ─────────────────────────────────────────────────
        $this->addDropdown($sheet, 'C2:C501', "\$AB\$2:\$AB\${$lastCat}");
        $this->addDropdown($sheet, 'D2:D501', "\$AC\$2:\$AC\${$lastBrand}");
        $this->addDropdown($sheet, 'I2:I501', '"1,0"');

        // ── Column widths ─────────────────────────────────────────────
        $widths = [
            'A' => 14, 'B' => 35, 'C' => 20, 'D' => 18,
            'E' => 35, 'F' => 45, 'G' => 20, 'H' => 22,
            'I' => 11, 'J' => 22, 'K' => 50,
            'L' => 20, 'M' => 14, 'N' => 10, 'O' => 10,
            'P' => 10, 'Q' => 10, 'R' => 10,
            'S' => 18, 'T' => 18, 'U' => 18, 'V' => 18,
            'W' => 18, 'X' => 18, 'Y' => 18, 'Z' => 18,
        ];
        foreach ($widths as $col => $width) $sheet->getColumnDimension($col)->setWidth($width);

        // Number format for price
        $sheet->getStyle('M2:M501')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);

        // Border for data area
        $sheet->getStyle('A1:Z3')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']]],
        ]);

        // Hide reference columns
        $sheet->getColumnDimension('AB')->setVisible(false);
        $sheet->getColumnDimension('AC')->setVisible(false);

        $sheet->freezePane('B2');

        // Note in header row about grouping
        $sheet->getComment('A1')->getText()->createTextRun(
            "product_code (opsional): diisi untuk mengelompokkan beberapa baris SKU ke satu produk.\n" .
            "Baris dengan product_code/name yang sama = produk yang sama, setiap baris = satu varian SKU.\n" .
            "online_code dan sku_code di-generate otomatis oleh sistem."
        );
    }

    private function addDropdown(Worksheet $sheet, string $range, string $formula1): void
    {
        $v = $sheet->getDataValidation($range);
        $v->setType(DataValidation::TYPE_LIST);
        $v->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $v->setAllowBlank(true)->setShowDropDown(true);
        $v->setShowInputMessage(false)->setShowErrorMessage(false);
        $v->setFormula1($formula1);
    }
}
