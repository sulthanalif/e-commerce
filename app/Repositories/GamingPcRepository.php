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
        $record = $this->getGamingPcData();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return GamingPc::create($data);
    }
}
