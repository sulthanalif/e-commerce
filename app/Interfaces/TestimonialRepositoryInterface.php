<?php

namespace App\Interfaces;

use App\Models\Testimonial;

interface TestimonialRepositoryInterface
{
    public function getLatest(): ?Testimonial;
    public function update(array $data): Testimonial;
}
