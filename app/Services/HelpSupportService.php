<?php

namespace App\Services;

use App\Models\HelpSupport;

class HelpSupportService
{
    public function getOrCreate(): HelpSupport
    {
        return HelpSupport::first() ?? HelpSupport::create([
            'faq' => [
                ['question' => 'Berapa lama estimasi pengiriman?', 'answer' => 'Estimasi pengiriman 2–5 hari kerja untuk area Jakarta, dan 3–7 hari kerja untuk luar Jakarta.'],
                ['question' => 'Apakah barang bergaransi resmi?', 'answer' => 'Ya, semua produk yang kami jual bergaransi resmi dari distributor atau produsen bersangkutan.'],
                ['question' => 'Bagaimana cara cek status pesanan?', 'answer' => 'Kamu bisa cek status pesanan melalui halaman Lacak Pesanan di website kami menggunakan nomor order.'],
                ['question' => 'Apakah bisa COD?', 'answer' => 'Saat ini kami belum menyediakan layanan COD. Pembayaran dapat dilakukan melalui transfer bank atau dompet digital.'],
                ['question' => 'Apakah ada garansi retur?', 'answer' => 'Produk dapat diretur dalam 7 hari jika terdapat kerusakan dari pabrik atau tidak sesuai pesanan.'],
            ],
        ]);
    }

    public function update(array $data): HelpSupport
    {
        $record = HelpSupport::first();

        if ($record) {
            $record->update($data);
            return $record;
        }

        return HelpSupport::create($data);
    }
}
