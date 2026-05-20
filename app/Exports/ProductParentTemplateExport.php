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

class ProductParentTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle
{
    public function title(): string
    {
        return 'Template Produk';
    }

    public function headings(): array
    {
        return [
            'product_code',
            'name',
            'category',
            'brand',
            'short_description',
            'description',
            'warranty',
            'tags',
            'length',
            'width',
            'height',
            'is_active',
            'attribute_names',
        ];
    }

    public function array(): array
    {
        return [
            [
                'GPU-001',
                'ROG Strix RTX 4090 OC',
                'GPU',
                'ASUS',
                'Kartu grafis flagship ASUS ROG untuk gaming 4K.',
                'ROG Strix GeForce RTX 4090 OC Edition 24GB GDDR6X dengan kipas triple-fan dan RGB Aura Sync.',
                '36 Bulan Resmi ASUS',
                'gaming, nvidia, flagship',
                '33.9',
                '14.6',
                '6.2',
                '1',
                'Warna',
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 35,
            'C' => 18,
            'D' => 18,
            'E' => 40,
            'F' => 50,
            'G' => 22,
            'H' => 25,
            'I' => 10,
            'J' => 10,
            'K' => 10,
            'L' => 12,
            'M' => 25,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        // Header row styling
        $sheet->getStyle('1:1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Example row styling
        $sheet->getStyle('2:2')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EFF6FF']],
        ]);

        // Freeze header row
        $sheet->freezePane('A2');

        return [];
    }
}
