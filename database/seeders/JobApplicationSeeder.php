<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class JobApplicationSeeder extends Seeder
{
    public function run(): void
    {
        // Tidak ada data lamaran awal — pelamar mengisi sendiri melalui halaman publik /careers
        $this->command->info('JobApplicationSeeder: skipped (no seed data).');
    }
}
