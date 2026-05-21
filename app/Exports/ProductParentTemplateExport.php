<?php

namespace App\Exports;

use App\Models\Brand;
use App\Models\Category;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;

class ProductParentTemplateExport implements WithEvents, WithTitle
{
    private array $categories = [];
    private array $brands     = [];

    public function __construct()
    {
        $this->categories = Category::orderBy('name')->pluck('name')->toArray();
        $this->brands     = Brand::orderBy('name')->pluck('name')->toArray();
    }

    public function title(): string
    {
        return 'Template Produk';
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
    // Hidden DATA sheet — master data lists for dropdowns
    // ─────────────────────────────────────────────────────────────────

    private function buildDataSheet(Spreadsheet $workbook): void
    {
        $dataSheet = new Worksheet($workbook, 'DATA');
        $workbook->addSheet($dataSheet);
        $dataSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $dataSheet->setCellValue('A1', 'kategori');
        $dataSheet->setCellValue('B1', 'brand');

        $row = 2;
        $maxRows = max(count($this->categories), count($this->brands), 1);
        for ($i = 0; $i < $maxRows; $i++) {
            $dataSheet->setCellValue("A{$row}", $this->categories[$i] ?? '');
            $dataSheet->setCellValue("B{$row}", $this->brands[$i] ?? '');
            $row++;
        }

        $lastRow = max(2, $row - 1);

        $workbook->addNamedRange(new NamedRange('DaftarKategori', $dataSheet, "\$A\$2:\$A\${$lastRow}"));
        $workbook->addNamedRange(new NamedRange('DaftarBrand',    $dataSheet, "\$B\$2:\$B\${$lastRow}"));
    }

    // ─────────────────────────────────────────────────────────────────
    // Template Produk sheet
    //
    // Columns:
    //   A = product_code      F = description
    //   B = name              G = warranty
    //   C = category (↓)     H = tags
    //   D = brand (↓)         I = is_active (↓)
    //   E = short_description J = attribute_names
    // ─────────────────────────────────────────────────────────────────

    private function buildTemplateSheet(Worksheet $sheet): void
    {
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
        $sheet->setCellValue('F2', 'ROG Strix GeForce RTX 4090 OC Edition 24GB GDDR6X dengan kipas triple-fan dan RGB Aura Sync.');
        $sheet->setCellValue('G2', '36 Bulan Resmi ASUS');
        $sheet->setCellValue('H2', 'gaming, nvidia, flagship');
        $sheet->setCellValue('I2', '1');
        $sheet->setCellValue('J2', 'Warna');

        // ── Data validations ────────────────────────────────────────

        // Category dropdown (C2:C201)
        $this->addListValidation($sheet, 'C2:C201', 'DaftarKategori');

        // Brand dropdown (D2:D201)
        $this->addListValidation($sheet, 'D2:D201', 'DaftarBrand');

        // is_active dropdown — simple inline list (I2:I201)
        $this->addListValidation($sheet, 'I2:I201', '"1,0"');

        // ── Styles ──────────────────────────────────────────────────

        // Header row
        $sheet->getStyle('A1:J1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Example row
        $sheet->getStyle('A2:J2')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
        ]);

        // Category + Brand + is_active columns — yellow to indicate dropdown
        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2:{$col}201")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FEF3C7']],
            ]);
        }
        // Re-apply blue tint on the example row for those columns
        foreach (['C', 'D', 'I'] as $col) {
            $sheet->getStyle("{$col}2")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
            ]);
        }

        // ── Column widths ────────────────────────────────────────────

        $widths = [
            'A' => 15, 'B' => 35, 'C' => 20, 'D' => 20,
            'E' => 40, 'F' => 50, 'G' => 22, 'H' => 25,
            'I' => 12, 'J' => 25,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A2');
    }

    // ─────────────────────────────────────────────────────────────────

    private function addListValidation(Worksheet $sheet, string $range, string $formula): void
    {
        $validation = $sheet->getDataValidation($range);
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(false); // false = show the dropdown arrow
        $validation->setShowInputMessage(false);
        $validation->setShowErrorMessage(false);
        $validation->setFormula1($formula);
    }
}
