<?php

namespace App\Repositories;

use App\Interfaces\GamingPcRepositoryInterface;
use App\Models\GamingPc;

class GamingPcRepository implements GamingPcRepositoryInterface
{
    public function getGamingPcData()
    {
        return GamingPc::first();
    }

    public function update(array $data): GamingPc
    {
        return GamingPc::updateOrCreate(
            ['id' => 1], // Mengunci pada baris pertama
            $data
        );
    }
}
