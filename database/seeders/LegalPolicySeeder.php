<?php

namespace Database\Seeders;

use App\Services\LegalPolicyService;
use Illuminate\Database\Seeder;

class LegalPolicySeeder extends Seeder
{
    public function run(): void
    {
        app(LegalPolicyService::class)->ensureDefaultsExist();
    }
}
