<?php

namespace App\Services;

use App\Dto\Testimonial\TestimonialDto;
use App\Models\Testimonial;

class TestimonialService
{
    public function getLatest(): ?Testimonial
    {
        return Testimonial::firstOrCreate([]);
    }

    public function update(TestimonialDto $dto): Testimonial
    {
        $data   = $dto->toArray();
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return Testimonial::create($data);
    }
}
