<?php

namespace Database\Seeders;

use App\Models\PcCompatibilityRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PcCompatibilitySeeder extends Seeder
{
    public function run(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
            PcCompatibilityRule::truncate();
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            PcCompatibilityRule::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        // ─────────────────────────────────────────────────────────────
        // Format atribut: "label_spec: nilai_yang_diharapkan"
        // Matching: case-insensitive, contains (partial match)
        // Spec label produk di DB pakai bahasa Indonesia ("Soket", "Tipe", "Dukungan RAM", dll.)
        // ─────────────────────────────────────────────────────────────

        $rules = [

            // ═══════════════════════════════════════════════════════
            // GROUP 1 — CPU ↔ Motherboard (kompatibilitas socket)
            // Setiap rule = satu pilihan socket yang valid.
            // Warning muncul jika TIDAK ADA rule yang terpenuhi.
            // ═══════════════════════════════════════════════════════

            [
                'name'        => 'Intel LGA1700 CPU ↔ LGA1700 Motherboard',
                'slot_a'      => 'cpu',
                'attribute_a' => 'soket: LGA1700',   // cocok: CPU Intel i5-13400F & i9-14900K → Soket: LGA1700
                'slot_b'      => 'mobo',
                'attribute_b' => 'soket: LGA1700',   // cocok: ASUS B760M-K D4 → Soket: Intel LGA1700
                'is_active'   => true,
                'notes'       => 'Prosesor Intel gen 12–14 (Alder/Raptor Lake) wajib dipasang di motherboard LGA1700.',
            ],
            [
                'name'        => 'AMD AM5 CPU ↔ AM5 Motherboard',
                'slot_a'      => 'cpu',
                'attribute_a' => 'soket: AM5',       // cocok: Ryzen 7 7800X3D & Ryzen 9 9950X → Soket: AM5 (LGA 1718)
                'slot_b'      => 'mobo',
                'attribute_b' => 'soket: AM5',       // cocok: ROG X670E-E → Soket: AMD AM5 (LGA 1718)
                'is_active'   => true,
                'notes'       => 'Prosesor AMD Ryzen 7000/9000 series (Zen 4/5) wajib dipasang di motherboard AM5.',
            ],

            // ═══════════════════════════════════════════════════════
            // GROUP 2 — RAM ↔ Motherboard (kompatibilitas tipe DDR)
            // ═══════════════════════════════════════════════════════

            [
                'name'        => 'DDR4 RAM ↔ DDR4 Motherboard',
                'slot_a'      => 'ram',
                'attribute_a' => 'tipe: DDR4',       // cocok: Kingston FURY Beast → Tipe: DDR4 SDRAM
                'slot_b'      => 'mobo',
                'attribute_b' => 'dukungan ram: DDR4', // cocok: B760M-K D4 → Dukungan RAM: DDR4, 2× DIMM...
                'is_active'   => true,
                'notes'       => 'RAM DDR4 hanya kompatibel dengan motherboard yang mendukung DDR4. Jangan campurkan slot DDR4 dengan modul DDR5.',
            ],
            [
                'name'        => 'DDR5 RAM ↔ DDR5 Motherboard',
                'slot_a'      => 'ram',
                'attribute_a' => 'tipe: DDR5',       // cocok: G.Skill Trident Z5 → Tipe: DDR5 SDRAM
                'slot_b'      => 'mobo',
                'attribute_b' => 'dukungan ram: DDR5', // cocok: ROG X670E-E → Dukungan RAM: DDR5 4× DIMM...
                'is_active'   => true,
                'notes'       => 'RAM DDR5 hanya kompatibel dengan motherboard yang mendukung DDR5. Slot DDR4 dan DDR5 secara fisik tidak bisa ditukar.',
            ],
        ];

        foreach ($rules as $rule) {
            PcCompatibilityRule::create($rule);
        }
    }
}
