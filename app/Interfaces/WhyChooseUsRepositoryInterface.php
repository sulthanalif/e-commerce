<?php

namespace App\Interfaces;

use App\Models\WhyChooseUs;

interface WhyChooseUsRepositoryInterface
{

    public function getLatest(): ?WhyChooseUs;
    public function update(array $data): WhyChooseUs;
}
