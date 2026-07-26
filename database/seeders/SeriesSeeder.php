<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Series;
use Illuminate\Database\Seeder;

class SeriesSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. ASUS ROG Series ────────────────────────────────────────────────
        Series::updateOrCreate(
            ['slug' => 'asus-rog-series'],
            [
                'name'            => 'ASUS ROG Series',
                'is_active'       => true,
                'sort_order'      => 1,
                'tagline'         => 'Republic of Gamers - For Those Who Dare',
                'hero_description' => 'Koleksi perangkat gaming ASUS ROG pilihan: performa tinggi, build quality premium, dan estetika yang menonjol untuk setup impianmu.',
                'story'           => 'ASUS Republic of Gamers (ROG) adalah lini premium ASUS yang dirancang khusus untuk gamer dan enthusiast. Dari pendingin, periferal, hingga aksesori, setiap produk ROG dibuat dengan standar tinggi untuk performa dan keandalan maksimal. Jaya PC Jakarta menghadirkan koleksi ROG resmi bergaransi untuk melengkapi rig impianmu.',
                'theme_color'     => '#e4002b',
                'hero_image'      => null,
                'config'          => [
                    'bg_color'       => '#0a0a0f',
                    'text_color'     => '#ffffff',
                    'btn_color'      => '#e4002b',
                    'btn_text_color' => '#ffffff',
                    'cta_text'       => 'Konsultasi Build ROG',
                    'cta_link'       => '',
                ],
                'feature_blocks'  => [
                    ['title' => 'Performa Tanpa Kompromi', 'description' => 'Komponen ROG dirancang untuk menopang beban gaming berat dan overclocking, dengan pendinginan efisien dan material premium.', 'layout' => 'left', 'image' => null],
                    ['title' => 'Estetika Aura Sync', 'description' => 'Pencahayaan RGB yang bisa disinkronkan antar-perangkat ROG untuk tampilan setup yang selaras dan memukau.', 'layout' => 'right', 'image' => null],
                    ['title' => 'Garansi Resmi & Dukungan Penuh', 'description' => 'Semua produk ROG di Jaya PC bergaransi resmi distributor dengan dukungan purna jual yang andal.', 'layout' => 'left', 'image' => null],
                ],
                'gallery'         => [],
                'specs'           => [
                    ['label' => 'Brand', 'value' => 'ASUS ROG (Republic of Gamers)'],
                    ['label' => 'Kategori', 'value' => 'Periferal & Aksesori Gaming'],
                    ['label' => 'Garansi', 'value' => 'Resmi Distributor'],
                    ['label' => 'Sync', 'value' => 'ASUS Aura Sync (produk tertentu)'],
                ],
                'product_ids'     => $this->productIdsByBrand('asus', 6),
            ]
        );

        // ── 2. Creator Build Series ───────────────────────────────────────────
        Series::updateOrCreate(
            ['slug' => 'creator-build-series'],
            [
                'name'            => 'Creator Build Series',
                'is_active'       => true,
                'sort_order'      => 2,
                'tagline'         => 'Rakitan untuk Kreator Konten',
                'hero_description' => 'Konfigurasi PC yang dioptimalkan untuk editing video, rendering 3D, dan multitasking berat. Cepat, senyap, dan andal.',
                'story'           => 'Bekerja dengan file besar butuh mesin yang tidak mengenal kompromi. Creator Build Series kami merakit komponen yang diseimbangkan untuk beban kerja kreatif: prosesor multi-core, memori lega, dan penyimpanan cepat. Setiap build dites dan bergaransi, siap menemani alur kerja produktifmu.',
                'theme_color'     => '#6d28d9',
                'hero_image'      => null,
                'config'          => [
                    'bg_color'       => '#0b0a12',
                    'text_color'     => '#ffffff',
                    'btn_color'      => '#7c3aed',
                    'btn_text_color' => '#ffffff',
                    'cta_text'       => 'Konsultasi Build Kreator',
                    'cta_link'       => '',
                ],
                'feature_blocks'  => [
                    ['title' => 'Render Lebih Cepat', 'description' => 'Prosesor multi-core dan GPU akselerasi memangkas waktu render sehingga kamu bisa fokus berkarya, bukan menunggu.', 'layout' => 'left', 'image' => null],
                    ['title' => 'Senyap Saat Bekerja', 'description' => 'Pendinginan yang dituning untuk operasi hening, nyaman untuk sesi editing panjang maupun perekaman.', 'layout' => 'right', 'image' => null],
                ],
                'gallery'         => [],
                'specs'           => [
                    ['label' => 'Fokus', 'value' => 'Editing, Rendering, Multitasking'],
                    ['label' => 'Penyimpanan', 'value' => 'NVMe SSD berkecepatan tinggi'],
                    ['label' => 'Garansi', 'value' => 'Resmi + Perakitan Bergaransi'],
                ],
                'product_ids'     => $this->productIdsByBrand('msi', 6),
            ]
        );

        $this->command->info('SeriesSeeder: 2 halaman series berhasil dibuat/diperbarui.');
        $this->command->line('  → ASUS ROG Series      : /series/asus-rog-series');
        $this->command->line('  → Creator Build Series : /series/creator-build-series');
        $this->command->line('  Kelola dari admin: Halaman Depan → Series / Portfolio');
    }

    /**
     * Ambil id produk aktif berdasarkan nama brand. Jika brand tidak ditemukan
     * atau kosong, fallback ke produk aktif mana pun agar seeder tetap berisi.
     */
    private function productIdsByBrand(string $brandKeyword, int $limit): array
    {
        $brandIds = Brand::where('name', 'like', "%{$brandKeyword}%")->pluck('id');

        $ids = Product::where('is_active', true)
            ->when($brandIds->isNotEmpty(), fn ($q) => $q->whereIn('brand_id', $brandIds))
            ->limit($limit)
            ->pluck('id')
            ->all();

        if (! empty($ids)) {
            return $ids;
        }

        // Fallback: produk aktif mana pun.
        return Product::where('is_active', true)->limit($limit)->pluck('id')->all();
    }
}
