<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Product;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil beberapa produk aktif untuk dipakai di tiap event
        $allProductIds = Product::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->pluck('id')
            ->toArray();

        $take = fn(int $n) => array_slice($allProductIds, 0, min($n, count($allProductIds)));

        // ── 1. FLASH SALE ─────────────────────────────────────────────────────
        $flashSale = Event::updateOrCreate(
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
                'config'      => [
                    'countdown_end' => now()->addDays(1)->format('Y-m-d\TH:i'),
                    'sale_badge'    => 'FLASH SALE',
                ],
            ]
        );

        if ($flashSale->products()->count() === 0 && count($allProductIds) > 0) {
            $ids = $take(10);
            $flashSale->products()->sync(
                collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->toArray()
            );
        }

        // ── 2. HARBOLNAS 6.6 ──────────────────────────────────────────────────
        $harbolnas = Event::updateOrCreate(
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
                'config'      => [
                    'badge_text'           => '6.6',
                    'celebration_subtitle' => 'Hari Belanja Online Nasional',
                ],
            ]
        );

        if ($harbolnas->products()->count() === 0 && count($allProductIds) > 0) {
            $ids = $take(12);
            $harbolnas->products()->sync(
                collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->toArray()
            );
        }

        // ── 3. ON SALE (General) ──────────────────────────────────────────────
        $onSale = Event::updateOrCreate(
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
                'config'      => [
                    'promo_label' => 'Special Sale',
                ],
            ]
        );

        if ($onSale->products()->count() === 0 && count($allProductIds) > 0) {
            $ids = $take(16);
            $onSale->products()->sync(
                collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->toArray()
            );
        }

        // ── 4. NEW ARRIVAL ────────────────────────────────────────────────────
        $newArrival = Event::updateOrCreate(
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
                'config'      => [
                    'days_range' => '30',
                ],
            ]
        );

        if ($newArrival->products()->count() === 0 && count($allProductIds) > 0) {
            // New arrival pakai produk yang paling baru
            $ids = $take(12);
            $newArrival->products()->sync(
                collect($ids)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->toArray()
            );
        }

        $this->command->info('EventSeeder: 4 event pages berhasil dibuat (semua non-aktif).');
        $this->command->line('  → Flash Sale      : /event/flash-sale');
        $this->command->line('  → Harbolnas 6.6   : /event/harbolnas-66');
        $this->command->line('  → On Sale         : /event/on-sale');
        $this->command->line('  → New Arrival     : /event/new-arrival');
        $this->command->line('  Aktifkan dari admin: Halaman Depan → Event & Promo');
    }
}
