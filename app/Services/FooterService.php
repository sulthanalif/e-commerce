<?php

namespace App\Services;

use App\Dto\Footer\FooterDto;
use App\Helpers\ImageHandler;
use App\Interfaces\FooterRepositoryInterface;
use App\Models\Footer;

class FooterService
{
    public function __construct(
        private FooterRepositoryInterface $repository
    ){}

    public function getLatest(): ?Footer
    {
        return $this->repository->getLatest();
    }

    /**
     * Memproses pembaruan data Footer dan optimasi Logo.
     */
    public function update(FooterDto $dto): Footer
    {
        $data = $dto->toArray();
        $currentData = $this->getLatest();

        // 🛡️ Logika Penanganan Logo via ImageHandler
        if ($dto->logo) {
            $data['logo'] = ImageHandler::upload(
                file: $dto->logo,
                directory: 'landing/footer',
                oldPath: $currentData?->logo,
                width: 300, // Logo biasanya tidak butuh terlalu lebar
                quality: 90
            );
        }

        return $this->repository->update($data);
    }
}
