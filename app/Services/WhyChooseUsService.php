<?php

namespace App\Services;

use App\Dto\Us\WhyChooseUsDto;
use App\Helpers\ImageHandler;
use App\Interfaces\WhyChooseUsRepositoryInterface;
use App\Models\WhyChooseUs;

class WhyChooseUsService
{
    public function __construct(
        private WhyChooseUsRepositoryInterface $repository
    ){}

    public function getLatest(): ?WhyChooseUs
    {
        return $this->repository->getLatest();
    }

    public function update(WhyChooseUsDto $dto): WhyChooseUs
    {
        $data = $dto->toArray();
        $currentData = $this->getLatest();

        if ($dto->image) {
            // Menggunakan ImageHandler sakti milik Yang Mulia
            $data['image'] = ImageHandler::upload(
                file: $dto->image,
                directory: 'landing/why-choose-us',
                oldPath: $currentData?->image,
                width: 1200 // Sedikit lebih lebar untuk gambar utama
            );
        }

        return $this->repository->update($data);
    }
}
