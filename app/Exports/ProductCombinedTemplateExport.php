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
        // ── Sheet 2: Reference data for dropdowns ────────────────────
        $spreadsheet = $sheet->getParent();
        $refSheet    = new Worksheet($spreadsheet, 'Referensi');
        $spreadsheet->addSheet($refSheet);

        $refSheet->setCellValue('A1', 'kategori');
        $refSheet->setCellValue('B1', 'brand');
        foreach ($this->categories as $i => $v) $refSheet->setCellValue('A' . ($i + 2), $v);
        foreach ($this->brands     as $i => $v) $refSheet->setCellValue('B' . ($i + 2), $v);

        $refSheet->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '6B7280']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
        ]);
        $refSheet->getColumnDimension('A')->setWidth(30);
        $refSheet->getColumnDimension('B')->setWidth(30);

        $lastCat   = max(2, count($this->categories) + 1);
        $lastBrand = max(2, count($this->brands) + 1);

        // Keep main sheet active
        $spreadsheet->setActiveSheetIndexByName($sheet->getTitle());

        // ── Headers ──────────────────────────────────────────────────
        // PARENT cols A–N  |  SKU cols O–AC
        $headers = [
            // parent
            'A'  => 'product_code',
            'B'  => 'name',
            'C'  => 'category',
            'D'  => 'brand',
            'E'  => 'short_description',
            'F'  => 'description',
            'G'  => 'warranty',
            'H'  => 'tags',
            'I'  => 'is_active',
            'J'  => 'image_url_1',
            'K'  => 'image_url_2',
            'L'  => 'image_url_3',
            'M'  => 'image_url_4',
            'N'  => 'image_url_5',
            // SKU
            'O'  => 'warehouse_sku',
            'P'  => 'price',
            'Q'  => 'stock',
            'R'  => 'weight',
            'S'  => 'length',
            'T'  => 'width',
            'U'  => 'height',
            'V'  => 'attribute_1_name',
            'W'  => 'attribute_1_value',
            'X'  => 'attribute_2_name',
            'Y'  => 'attribute_2_value',
            'Z'  => 'attribute_3_name',
            'AA' => 'attribute_3_value',
            'AB' => 'attribute_4_name',
            'AC' => 'attribute_4_value',
            // tambahan (khusus filter toko), di ujung supaya kolom lama tidak bergeser
            'AD' => 'extra_categories',
            'AE' => 'extra_brands',
        ];

        foreach ($headers as $col => $label) $sheet->setCellValue("{$col}1", $label);

        // ── Styles: header row ────────────────────────────────────────
        // Parent header (A–N) = dark blue, SKU header (O–AC) = dark orange
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('O1:AC1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Dropdown columns: light yellow
        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2:{$col}501")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            ]);
        }

        // ── Dropdowns ─────────────────────────────────────────────────
        $this->addDropdown($sheet, 'C2:C501', "Referensi!\$A\$2:\$A\${$lastCat}");
        $this->addDropdown($sheet, 'D2:D501', "Referensi!\$B\$2:\$B\${$lastBrand}");
        $this->addDropdown($sheet, 'I2:I501', '"1,0"');

        // ── Column widths ─────────────────────────────────────────────
        $widths = [
            'A'  => 14, 'B'  => 35, 'C'  => 20, 'D'  => 18,
            'E'  => 35, 'F'  => 45, 'G'  => 20, 'H'  => 22,
            'I'  => 11,
            'J'  => 35, 'K'  => 35, 'L'  => 35, 'M'  => 35, 'N'  => 35,
            'O'  => 20, 'P'  => 14, 'Q'  => 10, 'R'  => 10,
            'S'  => 10, 'T'  => 10, 'U'  => 10,
            'V'  => 18, 'W'  => 18, 'X'  => 18, 'Y'  => 18,
            'Z'  => 18, 'AA' => 18, 'AB' => 18, 'AC' => 18,
            'AD' => 30, 'AE' => 30,
        ];
        foreach ($widths as $col => $width) $sheet->getColumnDimension($col)->setWidth($width);

        // Number format for price
        $sheet->getStyle('P2:P501')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);

        $sheet->getStyle('AD1:AE1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Border for header row only
        $sheet->getStyle('A1:AE1')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']]],
        ]);

        $sheet->freezePane('B2');

        $sheet->getComment('A1')->getText()->createTextRun(
            "product_code (opsional): diisi untuk mengelompokkan beberapa baris SKU ke satu produk.\n" .
            "Baris dengan product_code/name yang sama = produk yang sama, setiap baris = satu varian SKU.\n" .
            "image_url_1–5: URL gambar produk (urutan kiri→kanan). Kosongkan yang tidak dipakai.\n" .
            "online_code dan sku_code di-generate otomatis oleh sistem."
        );

        $sheet->getComment('AD1')->getText()->createTextRun(
            "extra_categories / extra_brands (opsional, diisi di baris pertama produk): nama dipisah koma.\n" .
            "Hanya untuk filter dan pencarian toko. Nama harus sudah terdaftar, yang tidak dikenal dilewati."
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
