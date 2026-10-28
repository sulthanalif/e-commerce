<?php

namespace App\Console\Commands;

use App\Services\PointService;
use Illuminate\Console\Command;

class ResetPoints extends Command
{
    protected $signature = 'points:reset';

    protected $description = 'Nolkan saldo poin member kalau tanggal reset di Setelan Promo & Poin sudah tiba.';

    public function handle(PointService $points): void
    {
        $count = $points->resetIfDue();

        $this->info($count === null ? 'Belum waktunya reset poin.' : "Poin {$count} member direset.");
    }
}
