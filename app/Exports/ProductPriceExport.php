<?php

namespace App\Exports;

use App\Models\ProductSku;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ProductPriceExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle
{
    public function title(): string
    {
        return 'Harga SKU';
    }

    public function query()
    {
        return ProductSku::query()
            ->with(['product.brand', 'product.category', 'attributeValues.attribute'])
            ->orderBy('product_id')
            ->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'sku_code',
            'warehouse_sku',
            'product_code',
            'nama_produk',
            'varian',
            'price',
            'cost_price',
        ];
    }

    public function map($sku): array
    {
        $varian = $sku->attributeValues
            ->map(fn ($av) => $av->attribute->name . ': ' . $av->value)
            ->join(', ');

        return [
            $sku->sku_code,
            $sku->warehouse_sku ?? '',
            $sku->product->product_code ?? '',
            $sku->product->name ?? '',
            $varian ?: 'Default',
            (float) $sku->price,
            $sku->cost_price !== null ? (float) $sku->cost_price : '',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 35, 'B' => 20, 'C' => 15,
            'D' => 40, 'E' => 30, 'F' => 18, 'G' => 18,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestRow();

        // Header
        $sheet->getStyle('1:1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Kolom sku_code, warehouse_sku, product_code, nama_produk, varian = read-only style (abu)
        $sheet->getStyle("A2:E{$lastRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
            'font' => ['color' => ['rgb' => '6B7280']],
        ]);

        // Kolom price & cost_price = bisa diisi (putih + format angka)
        $sheet->getStyle("F2:G{$lastRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
            'font' => ['bold' => true],
        ]);
        $sheet->getStyle("F2:G{$lastRow}")
              ->getNumberFormat()
              ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        $sheet->freezePane('F2');

        return [];
    }
}
