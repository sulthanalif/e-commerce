<?php

namespace App\Repositories;

use App\Interfaces\WhyChooseUsRepositoryInterface;
use App\Models\WhyChooseUs;

class WhyChooseUsRepository implements WhyChooseUsRepositoryInterface
{
    public function getLatest(): ?WhyChooseUs
    {
        return WhyChooseUs::first();
    }

    public function update(array $data): WhyChooseUs
    {
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return WhyChooseUs::create($data);
    }
}
