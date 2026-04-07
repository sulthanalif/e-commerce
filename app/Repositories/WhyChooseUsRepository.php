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
        return WhyChooseUs::updateOrCreate(
            ['id' => 1],
            $data
        );
    }
}
