<?php

namespace App\Services;

use App\Dto\Testimonial\TestimonialDto;
use App\Interfaces\TestimonialRepositoryInterface;
use App\Models\Testimonial;

class TestimonialService
{
    public function __construct(
        private TestimonialRepositoryInterface $repository
    ){}

    public function getLatest(): ?Testimonial
    {
        return $this->repository->getLatest();
    }

    /**
     * Memproses pembaruan data testimoni dan statistik dari DTO.
     */
    public function update(TestimonialDto $dto): Testimonial
    {
        // Konversi DTO yang suci menjadi array untuk disimpan di database
        return $this->repository->update($dto->toArray());
    }
}
