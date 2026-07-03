<?php

namespace App\Services;

use App\Models\PcBuilderSection;

class PcBuilderSectionService
{
    public function getOrCreate(): PcBuilderSection
    {
        return PcBuilderSection::first() ?? PcBuilderSection::create([
            'hero_badge' => 'PC Configurator Gratis',
            'hero_title' => 'Rakit PC Impianmu',
            'hero_desc'  => 'Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik dengan harga kompetitif & garansi resmi distributor. Gratis, tanpa tekanan.',
            'how_it_works' => [
                ['title' => 'Pilih Budget & Kebutuhan', 'desc' => 'Tentukan budget yang tersedia dan untuk apa PC akan digunakan — gaming, kreator konten, office, atau workstation profesional.'],
                ['title' => 'Dapatkan Rekomendasi Komponen', 'desc' => 'Tim ahli kami merekomendasikan kombinasi komponen terbaik yang dioptimalkan untuk budget dan kebutuhanmu — GPU, CPU, RAM, SSD, dan lainnya.'],
                ['title' => 'Order & Kami Rakit Gratis', 'desc' => 'Tambahkan ke keranjang dan checkout, atau konsultasikan via WhatsApp untuk custom build. Kami rakit PC-mu secara gratis oleh teknisi profesional.'],
            ],
            'faq' => [
                ['question' => 'Apakah rekomendasi ini bisa disesuaikan?', 'answer' => 'Tentu! Rekomendasi ini adalah titik awal. Kamu bisa konsultasikan via WhatsApp untuk penyesuaian berdasarkan game spesifik, preferensi brand, atau komponen yang sudah kamu miliki. Tim kami akan memberi saran yang paling sesuai.'],
                ['question' => 'Apakah harga sudah termasuk biaya rakit?', 'answer' => 'Biaya perakitan GRATIS untuk semua pembelian komponen di Jaya PC. Estimasi waktu perakitan 1-3 hari kerja tergantung antrian dan kompleksitas build. Tim teknisi kami berpengalaman dan menggunakan standar profesional.'],
                ['question' => 'Bagaimana jika saya sudah punya beberapa komponen?', 'answer' => 'Konsultasikan via WhatsApp dengan menyebutkan komponen yang sudah kamu miliki (misal: RAM sudah ada, atau case sudah ada). Kami akan merekomendasikan komponen yang kompatibel dan melengkapi build-mu secara optimal.'],
                ['question' => 'Apakah ada garansi untuk PC rakitan?', 'answer' => 'Setiap komponen mendapat garansi resmi dari distributor masing-masing brand (bukan garansi toko). Jika ada masalah dalam 3 hari pertama, klaim langsung ke kami. Kami juga memberikan garansi perakitan — jika ada masalah akibat kesalahan rakit, kami perbaiki gratis.'],
            ],
        ]);
    }

    public function update(array $data): PcBuilderSection
    {
        $record = PcBuilderSection::first();

        if ($record) {
            $record->update($data);
            return $record;
        }

        return PcBuilderSection::create($data);
    }
}
