<?php

namespace Database\Seeders;

use App\Models\PcPackage;
use App\Models\Portfolio;
use Illuminate\Database\Seeder;

class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $portfolio = Portfolio::singleton();

        $portfolio->update([
            'name'             => 'Portfolio Rakitan Jaya PC',
            'is_active'        => true,
            'tagline'          => 'Build yang sudah kami rakit — tinggal sesuaikan komponennya',
            'hero_description' => 'Setiap build di bawah ini sudah teruji dan siap kirim. Buka detailnya untuk mengganti prosesor, kartu grafis, memori, sampai casing sesuai kebutuhan dan budget kamu.',
            'story'            => 'Kami tidak menjual rakitan asal jadi. Setiap konfigurasi diseimbangkan supaya tidak ada komponen yang jadi penghambat — prosesor sepadan dengan kartu grafis, daya PSU cukup, dan pendinginan sesuai beban kerja. Kalau ada komponen yang ingin kamu ganti, semuanya tetap dicek kompatibilitasnya sebelum dirakit.',
            'config'           => [
                'cta_text' => 'Konsultasi Build',
                'cta_link' => '',
            ],
            'feature_blocks'   => [
                ['title' => 'Dirakit & Dites Sebelum Dikirim', 'description' => 'Setiap unit melewati stress test dan pemeriksaan suhu sebelum dikemas, jadi PC sampai di tanganmu dalam kondisi siap pakai.', 'layout' => 'left', 'image' => null],
                ['title' => 'Komponen Bisa Diganti', 'description' => 'Tidak cocok dengan salah satu komponen? Ganti langsung di halaman detail build — harga menyesuaikan otomatis.', 'layout' => 'right', 'image' => null],
                ['title' => 'Garansi Resmi & Perakitan', 'description' => 'Komponen bergaransi resmi distributor, ditambah garansi perakitan dari Jaya PC Jakarta.', 'layout' => 'left', 'image' => null],
            ],
            'gallery'          => [],
            'specs'            => [
                ['label' => 'Perakitan', 'value' => 'Cable management + stress test'],
                ['label' => 'Garansi', 'value' => 'Resmi distributor + garansi rakit'],
                ['label' => 'Pengiriman', 'value' => 'Packing kayu untuk luar Jabodetabek'],
            ],
            'pc_package_ids'   => PcPackage::where('is_active', true)
                ->whereNull('user_id')
                ->orderBy('type')->orderBy('order')
                ->limit(6)->pluck('id')->all(),
        ]);

        $count = count($portfolio->pc_package_ids ?? []);
        $this->command->info("PortfolioSeeder: halaman /portfolio siap dengan {$count} PC build.");
        $this->command->line('  Kelola dari admin: Halaman Depan → Portfolio');
    }
}
