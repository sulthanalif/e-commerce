<?php

namespace Database\Seeders;

use App\Models\PcBudgetTier;
use App\Models\PcPackageType;
use Illuminate\Database\Seeder;

/**
 * Nilai awal disamakan persis dengan yang dulu hardcode di PcBuilder.vue, supaya
 * tampilan /pc-builder dan widget beranda tidak berubah sampai admin mengeditnya.
 *
 * updateOrCreate berdasarkan `key`: seeder boleh dijalankan ulang tanpa menduplikasi,
 * tapi juga akan menimpa perubahan admin pada baris yang sama.
 */
class PcOptionSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            ['0-3jt',   'Rp 0 – 3 Juta',   'Starter',            'fa-solid fa-piggy-bank', 0,          3_000_000,  'Cocok untuk kebutuhan office ringan, browsing, dan multimedia dasar.',                 'Office Ringan · Browsing'],
            ['3-5jt',   'Rp 3 – 5 Juta',   'Entry Level',        'fa-solid fa-wallet',     3_000_000,  5_000_000,  'Ideal untuk gaming 1080p medium, browsing, dan pekerjaan office ringan.',              'Gaming 1080p · Office'],
            ['5-10jt',  'Rp 5 – 10 Juta',  'Mid-Range',          'fa-solid fa-gamepad',    5_000_000,  10_000_000, 'Gaming 1080p high settings hingga 1440p. Performa seimbang untuk semua kebutuhan.',    'Gaming 1080p-1440p'],
            ['10-20jt', 'Rp 10 – 20 Juta', 'High-End',           'fa-solid fa-bolt',       10_000_000, 20_000_000, 'Gaming 1440p ultra hingga 4K. Cocok untuk kreator konten & workstation.',              'Gaming 1440p-4K · Creator'],
            ['20jt+',   'Rp 20 Juta+',     'Flagship / Extreme', 'fa-solid fa-crown',      20_000_000, null,       'PC gaming 4K ultra tanpa kompromi. AI workstation & rendering profesional.',           'Gaming 4K Ultra · AI'],
        ];

        foreach ($tiers as $i => [$key, $title, $label, $icon, $min, $max, $desc, $tag]) {
            PcBudgetTier::updateOrCreate(['key' => $key], [
                'title'       => $title,
                'label'       => $label,
                'description' => $desc,
                'tag'         => $tag,
                'icon'        => $icon,
                'min_price'   => $min,
                'max_price'   => $max,
                'sort_order'  => $i,
                'is_active'   => true,
            ]);
        }

        $types = [
            ['gaming',      'Gaming',          'Prioritas: GPU & CPU',           'fa-solid fa-gamepad',   'Dioptimalkan untuk frame rate tinggi. GPU dan CPU adalah komponen prioritas utama.',            ['FPS Tinggi', 'Ray Tracing', 'DLSS']],
            ['kreator',     'Kreator Konten',  'Prioritas: CPU & RAM',           'fa-solid fa-palette',   'Video editing, 3D rendering, streaming. Lebih banyak core CPU dan VRAM lebih besar.',           ['Video Edit 4K', '3D Render', 'AI']],
            ['office',      'Office & Kerja',  'Prioritas: Efisiensi & Hemat',   'fa-solid fa-briefcase', 'Produktivitas sehari-hari, multitasking, meeting online. Hemat listrik dan bertenaga.',         ['Multitasking', 'Hemat Listrik', 'Handal']],
            ['workstation', 'Workstation',     'Prioritas: Core & VRAM',         'fa-solid fa-server',    'CAD, simulasi, machine learning. Membutuhkan CPU core banyak dan RAM ECC.',                     ['CAD / BIM', 'ML / AI', 'Simulasi']],
            ['bebas',       'Bebas / Lainnya', 'Prioritas: Fleksibel',           'fa-solid fa-shapes',    'Gak masuk kategori di atas? Ini rekomendasi umum yang bisa disesuaikan lagi lewat konsultasi.', ['Serbaguna', 'Custom']],
        ];

        foreach ($types as $i => [$key, $title, $label, $icon, $desc, $chips]) {
            PcPackageType::updateOrCreate(['key' => $key], [
                'title'       => $title,
                'label'       => $label,
                'description' => $desc,
                'chips'       => $chips,
                'icon'        => $icon,
                'sort_order'  => $i,
                'is_active'   => true,
            ]);
        }
    }
}
