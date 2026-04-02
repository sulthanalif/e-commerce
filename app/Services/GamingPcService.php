<?php

namespace App\Services;

use App\Dto\Pc\GamingPcDto;
use App\Helpers\ImageHandler;
use App\Interfaces\GamingPcRepositoryInterface;
use App\Models\GamingPc;
use Illuminate\Http\UploadedFile;

class GamingPcService
{
    public function __construct(
        private GamingPcRepositoryInterface $repository
    ){}

    public function dataGamingPc()
    {
        return $this->repository->getGamingPcData();
    }

    public function update(GamingPcDto $dto): GamingPc
    {
        // 1. Ambil data lama untuk referensi penghapusan file lama
        $oldData = $this->repository->getGamingPcData();

        $data = $dto->toArray();

        // 2. Olah Background Image (Jika ada upload baru)
        if ($dto->background_image instanceof UploadedFile) {
            $data['background_image'] = ImageHandler::upload(
                file: $dto->background_image,
                directory: 'landing/gaming-pc',
                oldPath: $oldData?->background_image,
                width: 1920 // Resolusi tinggi untuk background
            );
        }

        // 3. Olah PC Internal Image (Jika ada upload baru)
        if ($dto->pc_image instanceof UploadedFile) {
            $data['pc_image'] = ImageHandler::upload(
                file: $dto->pc_image,
                directory: 'landing/gaming-pc',
                oldPath: $oldData?->pc_image,
                width: 1000 // Resolusi cukup untuk configurator box
            );
        }

        // 4. Perintahkan Repository untuk menyimpan ke Database
        return $this->repository->update($data);
    }
}
