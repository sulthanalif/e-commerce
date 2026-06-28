<?php

namespace App\Exports;

use App\Models\ProductSku;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ProductPriceExport implements WithEvents, WithTitle
{
    private array $skuData = [];

    public function __construct()
    {
        $this->skuData = ProductSku::query()
            ->with('product:id,name')
            ->select('sku_code', 'warehouse_sku', 'price', 'product_id')
            ->orderBy('sku_code')
            ->get()
            ->map(fn ($sku) => [
                'code'      => $sku->sku_code,
                'name'      => $sku->product?->name ?? '',
                'warehouse' => $sku->warehouse_sku ?? '',
                'price'     => (float) $sku->price,
            ])
            ->toArray();
    }

    public function title(): string
    {
        return 'Template Harga';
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

    private function buildSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        // ── Headers ──────────────────────────────────────────────────────
        $headers = ['sku_code', 'nama_produk', 'warehouse_sku', 'current_price', 'price'];
        foreach ($headers as $i => $header) {
            $col = chr(65 + $i); // A, B, C, D, E
            $sheet->setCellValue("{$col}1", $header);
        }

        $sheet->getStyle('A1:E1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // ── Data rows ─────────────────────────────────────────────────────
        $row = 2;
        foreach ($this->skuData as $sku) {
            $sheet->setCellValue("A{$row}", $sku['code']);
            $sheet->setCellValue("B{$row}", $sku['name']);
            $sheet->setCellValue("C{$row}", $sku['warehouse']);
            $sheet->setCellValue("D{$row}", $sku['price']);
            // E (price) left blank — user fills in

            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F9FAFB']],
                ]);
            }

            $row++;
        }

        $lastRow = max(2, $row - 1);

        // ── Styles ────────────────────────────────────────────────────────
        // A-D: read-only looking (gray, italic)
        $sheet->getStyle("A2:D{$lastRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
            'font' => ['color' => ['rgb' => '6B7280'], 'italic' => true],
        ]);

        // E: input column (green, bold)
        $sheet->getStyle("E2:E{$lastRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFDF5']],
            'font' => ['bold' => true],
        ]);

        // Number format for price columns
        $sheet->getStyle("D2:E{$lastRow}")
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER);

        // ── Column widths ─────────────────────────────────────────────────
        $sheet->getColumnDimension('A')->setWidth(35);
        $sheet->getColumnDimension('B')->setWidth(45);
        $sheet->getColumnDimension('C')->setWidth(22);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(18);

        $sheet->freezePane('E2');
    }
}
