<?php

namespace App\Interfaces;

use App\Models\GamingPc;

interface GamingPcRepositoryInterface
{
    public function getGamingPcData();
    public function update(array $data): GamingPc;
}
