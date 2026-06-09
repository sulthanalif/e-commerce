<?php

namespace App\Repositories;

use App\Interfaces\TestimonialRepositoryInterface;
use App\Models\Testimonial;

class TestimonialRepository implements TestimonialRepositoryInterface
{
    public function getLatest(): ?Testimonial
    {
        return Testimonial::first();
    }

    public function update(array $data): Testimonial
    {
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return Testimonial::create($data);
    }
}
