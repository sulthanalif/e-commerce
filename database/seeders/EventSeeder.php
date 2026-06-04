<?php

namespace Database\Seeders;

use App\Models\Discount;
use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $flashSaleDiscount = Discount::where('title', 'Flash Sale Storage')->first();
        $gajianDiscount    = Discount::where('title', 'Gajian Sale Mei 2026')->first();

        // ── 1. FLASH SALE ─────────────────────────────────────────────────────
        Event::updateOrCreate(
            ['slug' => 'flash-sale'],
            [
                'name'        => 'Flash Sale',
                'type'        => 'flash_sale',
                'is_active'   => false,
                'is_homepage' => false,
                'headline'    => 'FLASH SALE',
                'subheadline' => 'Harga terendah hari ini! Stok terbatas, jangan sampai kehabisan.',
                'theme_color' => '#ef4444',
                'banner_image'=> null,
                'start_date'  => null,
                'end_date'    => now()->addDays(1)->toDateString(),
                'discount_id' => $flashSaleDiscount?->id,
                'config'      => [
                    // Countdown & badge
                    'countdown_end' => now()->addDays(1)->format('Y-m-d\TH:i'),
                    'sale_badge'    => 'FLASH SALE',
                    // Warna (opsional — override theme_color)
                    'bg_color'       => '#0a0a0a',
                    'text_color'     => '#ffffff',
                    'btn_color'      => '#ef4444',
                    'btn_text_color' => '#ffffff',
                ],
            ]
        );

        // ── 2. HARBOLNAS 6.6 ──────────────────────────────────────────────────
        Event::updateOrCreate(
            ['slug' => 'harbolnas-66'],
            [
                'name'        => 'Harbolnas 6.6',
                'type'        => 'harbolnas',
                'is_active'   => false,
                'is_homepage' => false,
                'headline'    => 'Hari Belanja Online Nasional',
                'subheadline' => 'Penawaran spesial satu hari saja! Diskon besar untuk semua kategori.',
                'theme_color' => '#7c3aed',
                'banner_image'=> null,
                'start_date'  => '2026-06-06',
                'end_date'    => '2026-06-06',
                'discount_id' => $gajianDiscount?->id,
                'config'      => [
                    // Harbolnas-specific
                    'badge_text'           => '6.6',
                    'celebration_subtitle' => 'Hari Belanja Online Nasional',
                    // Warna
                    'bg_color'       => '#7c3aed',
                    'text_color'     => '#ffffff',
                    'btn_color'      => '#ffffff',
                    'btn_text_color' => '#7c3aed',
                ],
            ]
        );

        // ── 3. ON SALE (General) ──────────────────────────────────────────────
        Event::updateOrCreate(
            ['slug' => 'on-sale'],
            [
                'name'        => 'On Sale',
                'type'        => 'on_sale',
                'is_active'   => false,
                'is_homepage' => false,
                'headline'    => 'Promo Spesial',
                'subheadline' => 'Harga terbaik untuk produk-produk pilihan kami.',
                'theme_color' => '#2563eb',
                'banner_image'=> null,
                'start_date'  => null,
                'end_date'    => null,
                'discount_id' => null,
                'config'      => [
                    // On Sale-specific
                    'promo_label' => 'SPECIAL SALE',
                    // Warna — btn putih agar kontras dengan bg biru
                    'bg_color'       => '#2563eb',
                    'text_color'     => '#ffffff',
                    'btn_color'      => '#ffffff',
                    'btn_text_color' => '#2563eb',
                ],
            ]
        );

        // ── 4. NEW ARRIVAL ────────────────────────────────────────────────────
        Event::updateOrCreate(
            ['slug' => 'new-arrival'],
            [
                'name'        => 'New Arrival',
                'type'        => 'new_arrival',
                'is_active'   => false,
                'is_homepage' => false,
                'headline'    => 'Produk Terbaru Kami',
                'subheadline' => 'Koleksi fresh yang baru hadir. Jadilah yang pertama memilikinya!',
                'theme_color' => '#10b981',
                'banner_image'=> null,
                'start_date'  => null,
                'end_date'    => null,
                'discount_id' => null,
                'config'      => [
                    // New Arrival-specific
                    'days_range' => 30,
                    // Warna — btn putih agar kontras dengan bg hijau
                    'bg_color'       => '#10b981',
                    'text_color'     => '#ffffff',
                    'btn_color'      => '#ffffff',
                    'btn_text_color' => '#10b981',
                ],
            ]
        );

        $this->command->info('EventSeeder: 4 event pages berhasil dibuat/diperbarui (semua non-aktif).');
        $this->command->line('  → Flash Sale    : /event/flash-sale'   . ($flashSaleDiscount ? " (diskon: {$flashSaleDiscount->title})" : ' (tanpa diskon)'));
        $this->command->line('  → Harbolnas 6.6 : /event/harbolnas-66' . ($gajianDiscount    ? " (diskon: {$gajianDiscount->title})"    : ' (tanpa diskon)'));
        $this->command->line('  → On Sale       : /event/on-sale (tanpa diskon)');
        $this->command->line('  → New Arrival   : /event/new-arrival (tanpa diskon)');
        $this->command->line('  Aktifkan dari admin: Halaman Depan → Event & Promo');
    }
}
