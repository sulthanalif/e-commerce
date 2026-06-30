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

        $this->categories = $cats   ?: ['(Belum ada kategori)'];
        $this->brands     = $brands ?: ['(Belum ada brand)'];
    }

    public function title(): string { return 'Template Produk'; }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => fn (AfterSheet $e) => $this->buildSheet($e->sheet->getDelegate()),
        ];
    }

    private function buildSheet(Worksheet $sheet): void
    {
        // ── Hidden reference columns ─────────────────────────────────────
        // P = category list, Q = brand list
        $sheet->setCellValue('P1', '_kategori');
        $sheet->setCellValue('Q1', '_brand');

        foreach ($this->categories as $i => $cat)   $sheet->setCellValue('P' . ($i + 2), $cat);
        foreach ($this->brands     as $i => $brand)  $sheet->setCellValue('Q' . ($i + 2), $brand);

        $lastCatRow   = max(2, count($this->categories) + 1);
        $lastBrandRow = max(2, count($this->brands) + 1);

        // ── Headers A–N ──────────────────────────────────────────────────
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
            'J' => 'image_url_1',
            'K' => 'image_url_2',
            'L' => 'image_url_3',
            'M' => 'image_url_4',
            'N' => 'image_url_5',
        ];

        foreach ($headers as $col => $header) $sheet->setCellValue("{$col}1", $header);

        // Example row
        $sheet->fromArray([
            'GPU-001',
            'ROG Strix RTX 4090 OC',
            $this->categories[0] ?? 'GPU',
            $this->brands[0] ?? 'ASUS',
            'Kartu grafis flagship ASUS ROG untuk gaming 4K.',
            'ROG Strix GeForce RTX 4090 OC Edition 24GB GDDR6X.',
            '36 Bulan Resmi ASUS',
            'gaming, nvidia, flagship',
            '1',
            'https://example.com/img1.jpg',
            'https://example.com/img2.jpg',
            '', '', '',
        ], null, 'A2');

        // ── Dropdowns ────────────────────────────────────────────────────
        $this->applyListValidation($sheet, 'C2:C201', "\$P\$2:\$P\${$lastCatRow}");
        $this->applyListValidation($sheet, 'D2:D201', "\$Q\$2:\$Q\${$lastBrandRow}");
        $this->applyListValidation($sheet, 'I2:I201', '"1,0"');

        // ── Styles ───────────────────────────────────────────────────────
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A2:N2')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
        ]);

        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2:{$col}201")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            ]);
        }
        // Restore example row highlight
        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
            ]);
        }

        // ── Column widths ─────────────────────────────────────────────────
        $widths = [
            'A' => 15, 'B' => 35, 'C' => 20, 'D' => 20,
            'E' => 40, 'F' => 50, 'G' => 22, 'H' => 25,
            'I' => 12,
            'J' => 35, 'K' => 35, 'L' => 35, 'M' => 35, 'N' => 35,
        ];
        foreach ($widths as $col => $width) $sheet->getColumnDimension($col)->setWidth($width);

        $sheet->getColumnDimension('P')->setVisible(false);
        $sheet->getColumnDimension('Q')->setVisible(false);

        $sheet->freezePane('A2');
    }

    private function applyListValidation(Worksheet $sheet, string $range, string $formula1): void
    {
        $v = $sheet->getDataValidation($range);
        $v->setType(DataValidation::TYPE_LIST);
        $v->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $v->setAllowBlank(true)->setShowDropDown(true);
        $v->setShowInputMessage(false)->setShowErrorMessage(false);
        $v->setFormula1($formula1);
    }
}
