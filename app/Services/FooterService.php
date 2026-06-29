<?php

namespace App\Services;

use App\Dto\Footer\FooterDto;
use App\Helpers\ImageHandler;
use App\Models\Footer;

class FooterService
{
    public function getLatest(): ?Footer
    {
        return Footer::firstOrCreate([]);
    }

    public function update(FooterDto $dto): Footer
    {
        $data        = $dto->toArray();
        $currentData = $this->getLatest();

        if ($dto->logo) {
            $data['logo'] = ImageHandler::upload(
                file: $dto->logo,
                directory: 'landing/footer',
                oldPath: $currentData?->logo,
                width: 300,
                quality: 90
            );
        }

        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return Footer::create($data);
    }
}
