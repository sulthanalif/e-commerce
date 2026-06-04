<?php

namespace Database\Seeders;

use App\Models\Discount;
use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        // Cari diskon yang tersedia untuk dikaitkan ke event
        $flashSaleDiscount  = Discount::where('title', 'like', '%Flash Sale%')->first();
        $gajianDiscount     = Discount::where('title', 'like', '%Gajian%')->first();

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
                'start_date'  => null,
                'end_date'    => null,
                'discount_id' => $flashSaleDiscount?->id,
                'config'      => [
                    'countdown_end' => now()->addDays(1)->format('Y-m-d\TH:i'),
                    'sale_badge'    => 'FLASH SALE',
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
                'start_date'  => null,
                'end_date'    => null,
                'discount_id' => $gajianDiscount?->id,
                'config'      => [
                    'badge_text'           => '6.6',
                    'celebration_subtitle' => 'Hari Belanja Online Nasional',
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
                'start_date'  => null,
                'end_date'    => null,
                'discount_id' => null,
                'config'      => [
                    'promo_label' => 'Special Sale',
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
                'start_date'  => null,
                'end_date'    => null,
                'discount_id' => null,
                'config'      => [
                    'days_range' => '30',
                ],
            ]
        );

        $this->command->info('EventSeeder: 4 event pages berhasil dibuat (semua non-aktif).');
        $this->command->line('  → Flash Sale    : /event/flash-sale'  . ($flashSaleDiscount ? " (diskon: {$flashSaleDiscount->title})" : ' (tanpa diskon)'));
        $this->command->line('  → Harbolnas 6.6 : /event/harbolnas-66' . ($gajianDiscount   ? " (diskon: {$gajianDiscount->title})"    : ' (tanpa diskon)'));
        $this->command->line('  → On Sale       : /event/on-sale (tanpa diskon)');
        $this->command->line('  → New Arrival   : /event/new-arrival (tanpa diskon)');
        $this->command->line('  Aktifkan dari admin: Halaman Depan → Event & Promo');
    }
}
