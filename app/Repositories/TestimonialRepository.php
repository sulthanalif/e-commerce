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
        // Mengunci pada ID 1 agar data tetap tunggal dan konsisten
        return Testimonial::updateOrCreate(
            ['id' => 1],
            $data
        );
    }
}
