<?php

namespace App\Services;

use App\Dto\Pc\GamingPcDto;
use App\Models\GamingPc;

class GamingPcService
{
    public function dataGamingPc(): ?GamingPc
    {
        return GamingPc::firstOrCreate([]);
    }

    public function update(GamingPcDto $dto): GamingPc
    {
        $data   = $dto->toArray();
        $record = $this->dataGamingPc();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return GamingPc::create($data);
    }
}
