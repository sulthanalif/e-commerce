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
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class ProductParentTemplateExport implements WithEvents, WithTitle
{
    private array $categories = [];
    private array $brands     = [];

    public function __construct()
    {
        $cats   = Category::orderBy('name')->pluck('name')->toArray();
        $brands = Brand::orderBy('name')->pluck('name')->toArray();

        // Excel hides ▼ when the list is empty — keep at least one placeholder.
        $this->categories = $cats   ?: ['(Belum ada kategori)'];
        $this->brands     = $brands ?: ['(Belum ada brand)'];
    }

    public function title(): string
    {
        return 'Template Produk';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->buildSheet($sheet);
            },
        ];
    }

    private function buildSheet(Worksheet $sheet): void
    {
        // ── Hidden reference columns (far right) ────────────────────────
        // M = category list   N = brand list
        // These columns will be hidden so users don't see them.

        $sheet->setCellValue('M1', '_kategori');
        $sheet->setCellValue('N1', '_brand');

        $catCount   = count($this->categories);
        $brandCount = count($this->brands);

        foreach ($this->categories as $i => $cat) {
            $sheet->setCellValue('M' . ($i + 2), $cat);
        }
        foreach ($this->brands as $i => $brand) {
            $sheet->setCellValue('N' . ($i + 2), $brand);
        }

        // Last row in each hidden column (min 2 so range is never empty)
        $lastCatRow   = max(2, $catCount + 1);
        $lastBrandRow = max(2, $brandCount + 1);

        // ── Template headers ────────────────────────────────────────────
        $headers = [
            'A' => 'product_code',
            'B' => 'name',
            'C' => 'category',
            'D' => 'brand',
            'E' => 'short_description',
            'F' => 'description',
            'G' => 'warranty',
            'H' => 'tags',
            'I' => 'is_active',
            'J' => 'attribute_names',
            'K' => 'image_urls',
        ];

        foreach ($headers as $col => $header) {
            $sheet->setCellValue("{$col}1", $header);
        }

        // Example row
        $sheet->setCellValue('A2', 'GPU-001');
        $sheet->setCellValue('B2', 'ROG Strix RTX 4090 OC');
        $sheet->setCellValue('C2', $this->categories[0] ?? 'GPU');
        $sheet->setCellValue('D2', $this->brands[0] ?? 'ASUS');
        $sheet->setCellValue('E2', 'Kartu grafis flagship ASUS ROG untuk gaming 4K.');
        $sheet->setCellValue('F2', 'ROG Strix GeForce RTX 4090 OC Edition 24GB GDDR6X.');
        $sheet->setCellValue('G2', '36 Bulan Resmi ASUS');
        $sheet->setCellValue('H2', 'gaming, nvidia, flagship');
        $sheet->setCellValue('I2', '1');
        $sheet->setCellValue('J2', 'Warna');
        $sheet->setCellValue('K2', 'https://example.com/img1.jpg, https://example.com/img2.jpg');

        // ── Data validations (same-sheet references — universally compatible) ──

        // Category dropdown C2:C201
        $this->applyListValidation($sheet, 'C2:C201', "\$M\$2:\$M\${$lastCatRow}");

        // Brand dropdown D2:D201
        $this->applyListValidation($sheet, 'D2:D201', "\$N\$2:\$N\${$lastBrandRow}");

        // is_active dropdown I2:I201
        $this->applyListValidation($sheet, 'I2:I201', '"1,0"');

        // ── Styles ──────────────────────────────────────────────────────

        $sheet->getStyle('A1:K1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A2:K2')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
        ]);

        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2:{$col}201")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            ]);
        }
        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
            ]);
        }

        // ── Column widths ────────────────────────────────────────────────
        $widths = [
            'A' => 15, 'B' => 35, 'C' => 20, 'D' => 20,
            'E' => 40, 'F' => 50, 'G' => 22, 'H' => 25,
            'I' => 12, 'J' => 25, 'K' => 60,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Hide the reference columns
        $sheet->getColumnDimension('M')->setVisible(false);
        $sheet->getColumnDimension('N')->setVisible(false);

        $sheet->freezePane('A2');
    }

    private function applyListValidation(Worksheet $sheet, string $range, string $formula1): void
    {
        $validation = $sheet->getDataValidation($range);
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowInputMessage(false);
        $validation->setShowErrorMessage(false);
        $validation->setFormula1($formula1);
    }
}
