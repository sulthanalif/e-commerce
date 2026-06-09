<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategoryIconUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $iconMap = [
            // Parent Categories
            'GAMING & PC COMPONENTS' => 'fa-solid fa-gamepad',
            'OFFICE & PRODUKTIVITAS' => 'fa-solid fa-briefcase',

            // Gaming & Components
            'GPU'       => 'fa-solid fa-microchip',
            'CPU'       => 'fa-solid fa-processor', // fontawesome doesn't have 'cpu', processor or microchip are common
            'RAM'       => 'fa-solid fa-memory',
            'STORAGE'   => 'fa-solid fa-hard-drive',
            'MOBO'      => 'fa-solid fa-circuit-board',
            'PSU'       => 'fa-solid fa-bolt',
            'PC CASE'   => 'fa-solid fa-box',
            'COOLING'   => 'fa-solid fa-fan',
            'PRE-BUILT' => 'fa-solid fa-desktop',

            // Office & Productivity
            'PC AIO'     => 'fa-solid fa-display',
            'MINI PC'    => 'fa-solid fa-cube',
            'MONITOR'    => 'fa-solid fa-tv',
            'KEYBOARD'   => 'fa-solid fa-keyboard',
            'NETWORKING' => 'fa-solid fa-network-wired',
            'CCTV'       => 'fa-solid fa-video',
            'SOFTWARE'   => 'fa-solid fa-compact-disc',
            'ENCLOSURE'  => 'fa-solid fa-database',
        ];

        foreach ($iconMap as $name => $icon) {
            Category::where('name', $name)->update(['icon' => $icon]);
        }

        // Optional: Update specifically by slug if names vary
        $slugMap = [
            'cpu' => 'fa-solid fa-microchip',
            'mobo' => 'fa-solid fa-microchip', // alternate
        ];

        foreach ($slugMap as $slug => $icon) {
             Category::where('slug', $slug)->update(['icon' => $icon]);
        }

        $this->command->info('Category icons updated to FontAwesome format.');
    }
}
