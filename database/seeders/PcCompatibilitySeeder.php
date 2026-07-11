<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PcCompatibilitySeeder extends Seeder
{
    public function run(): void
    {
        // 1. Truncate existing product compatibilities
        DB::table('product_compatibilities')->truncate();

        // 2. Fetch CPUs, Motherboards, and RAMs
        $cpus = Product::whereHas('category', fn($q) => $q->where('name', 'CPU'))
            ->where('is_active', true)
            ->get(['id', 'name']);

        $motherboards = Product::whereHas('category', fn($q) => $q->where('name', 'MOTHERBOARD'))
            ->where('is_active', true)
            ->get(['id', 'name']);

        $rams = Product::whereHas('category', fn($q) => $q->where('name', 'RAM'))
            ->where('is_active', true)
            ->get(['id', 'name']);

        $this->command->info("Found {$cpus->count()} CPUs, {$motherboards->count()} Motherboards, {$rams->count()} RAMs.");

        // 3. Helper to parse socket
        $parseSocket = function (string $name): ?string {
            $nameLower = strtolower($name);
            if (str_contains($nameLower, 'am5')) return 'AM5';
            if (str_contains($nameLower, 'am4')) return 'AM4';
            if (preg_match('/lga\s*1700/i', $name)) return 'LGA1700';
            if (preg_match('/lga\s*1200/i', $name)) return 'LGA1200';
            if (preg_match('/lga\s*1151/i', $name)) return 'LGA1151';
            if (preg_match('/lga\s*1150/i', $name)) return 'LGA1150';
            if (preg_match('/lga\s*1155/i', $name)) return 'LGA1155';
            return null;
        };

        // 4. Helper to parse DDR
        $parseDdr = function (string $name): ?string {
            $nameLower = strtolower($name);
            if (str_contains($nameLower, 'ddr5')) return 'DDR5';
            if (str_contains($nameLower, 'ddr4')) return 'DDR4';
            if (str_contains($nameLower, 'ddr3')) return 'DDR3';
            return null;
        };

        // Parse attributes
        $cpuData = [];
        foreach ($cpus as $cpu) {
            $socket = $parseSocket($cpu->name);
            if ($socket) {
                $cpuData[] = ['id' => $cpu->id, 'socket' => $socket, 'name' => $cpu->name];
            }
        }

        $mbData = [];
        foreach ($motherboards as $mb) {
            $socket = $parseSocket($mb->name);
            // If socket not found in name, check if we can guess from chips (e.g. A520, B550 -> AM4; B650, X670 -> AM5; B760, H610, Z790 -> LGA1700)
            if (!$socket) {
                $nameLower = strtolower($mb->name);
                if (preg_match('/\b(a520|b550|x570|b450|x470|a320)\b/', $nameLower)) {
                    $socket = 'AM4';
                } elseif (preg_match('/\b(b650|x670|a620)\b/', $nameLower)) {
                    $socket = 'AM5';
                } elseif (preg_match('/\b(b760|h610|z790|h770|b660|z690|h670)\b/', $nameLower)) {
                    $socket = 'LGA1700';
                } elseif (preg_match('/\b(b560|h510|z590|b460|h410|z490)\b/', $nameLower)) {
                    $socket = 'LGA1200';
                }
            }
            $ddr = $parseDdr($mb->name) ?? 'DDR4'; // default to DDR4 if not specified
            if ($socket) {
                $mbData[] = ['id' => $mb->id, 'socket' => $socket, 'ddr' => $ddr, 'name' => $mb->name];
            }
        }

        $ramData = [];
        foreach ($rams as $ram) {
            $ddr = $parseDdr($ram->name);
            // Ignore sodimm/laptop RAM if possible to keep it clean, but let's keep all for compatibility
            if ($ddr) {
                $ramData[] = ['id' => $ram->id, 'ddr' => $ddr, 'name' => $ram->name];
            }
        }

        $this->command->info("Parsed " . count($cpuData) . " CPUs with sockets, " . count($mbData) . " Motherboards, " . count($ramData) . " RAMs.");

        $now = now();
        $compatRows = [];

        // 5. Match CPUs & Motherboards
        foreach ($cpuData as $cpu) {
            foreach ($mbData as $mb) {
                if ($cpu['socket'] === $mb['socket']) {
                    $compatRows[] = [
                        'product_id' => $cpu['id'],
                        'compatible_product_id' => $mb['id'],
                        'is_primary' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $compatRows[] = [
                        'product_id' => $mb['id'],
                        'compatible_product_id' => $cpu['id'],
                        'is_primary' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        // 6. Match Motherboards & RAMs
        foreach ($mbData as $mb) {
            foreach ($ramData as $ram) {
                if ($mb['ddr'] === $ram['ddr']) {
                    // Avoid duplicate rows
                    $compatRows[] = [
                        'product_id' => $mb['id'],
                        'compatible_product_id' => $ram['id'],
                        'is_primary' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $compatRows[] = [
                        'product_id' => $ram['id'],
                        'compatible_product_id' => $mb['id'],
                        'is_primary' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        $this->command->info("Inserting " . count($compatRows) . " compatibility records...");

        // Insert in chunks of 500
        $chunks = array_chunk($compatRows, 500);
        foreach ($chunks as $chunk) {
            DB::table('product_compatibilities')->insert($chunk);
        }

        $this->command->info("Successfully seeded product compatibilities!");
    }
}
