<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ProductSkuTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle
{
    public function title(): string
    {
        return 'Template SKU';
    }

    public function headings(): array
    {
        return [
            'product_code',
            'attribute_1_name',
            'attribute_1_value',
            'attribute_2_name',
            'attribute_2_value',
            'warehouse_sku',
            'price',
            'cost_price',
            'stock',
            'weight',
        ];
    }

    public function array(): array
    {
        return [
            ['GPU-001', 'Warna', 'Hitam', '', '', 'WH-GPU-001', '17500000', '15000000', '10', '1450'],
            ['GPU-001', 'Warna', 'Putih', '', '', 'WH-GPU-002', '17800000', '15200000', '5',  '1450'],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 35,
            'B' => 20,
            'C' => 20,
            'D' => 20,
            'E' => 20,
            'F' => 18,
            'G' => 15,
            'H' => 15,
            'I' => 10,
            'J' => 12,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('1:1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '92400E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('2:3')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFFBEB']],
        ]);

        $sheet->freezePane('A2');

        return [];
    }
}
