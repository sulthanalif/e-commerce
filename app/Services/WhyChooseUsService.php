<?php

namespace App\Services;

use App\Dto\Us\WhyChooseUsDto;
use App\Models\WhyChooseUs;

class WhyChooseUsService
{
    public function getLatest(): ?WhyChooseUs
    {
        return WhyChooseUs::firstOrCreate([]);
    }

    public function update(WhyChooseUsDto $dto): WhyChooseUs
    {
        $data   = $dto->toArray();
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return WhyChooseUs::create($data);
    }
}
