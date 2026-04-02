<?php

namespace App\Services;

use App\Dto\Header\HeaderDto;
use App\Helpers\ImageHandler;
use App\Interfaces\HeaderRepositoryInterface;
use App\Models\Header;
use Illuminate\Http\UploadedFile;

class HeaderService
{
    public function __construct(
        private HeaderRepositoryInterface $repository
    ){}

    public function dataHeader()
    {
        return $this->repository->dataHeader();
    }

    public function update(Header $header, HeaderDto $dto): bool
    {
        // 1. Ambil data jumbotron lama dari database untuk referensi penghapusan
        $oldJumbotron = $header->jumbotron ?? [];

        // 2. Olah data Jumbotron DTO
        $processedJumbotron = $dto->jumbotron->map(function ($item, $index) use ($oldJumbotron) {

            // Ambil path lama jika ada di index yang sama
            $oldPath = isset($oldJumbotron[$index]['image']) ? $oldJumbotron[$index]['image'] : null;

            // Cek apakah 'image' adalah file baru yang diunggah
            if (isset($item['image']) && $item['image'] instanceof UploadedFile) {

                // Gunakan Helper Sakti untuk Upload, Optimasi (WebP), dan Hapus File Lama
                $item['image'] = ImageHandler::upload(
                    file: $item['image'],
                    directory: 'landing/jumbotron',
                    oldPath: $oldPath, // Otomatis hapus file lama jika ada
                    width: 1200,       // Jumbotron biasanya butuh resolusi lebih besar
                    quality: 85
                );
            }

            // Bersihkan sisa-sisa properti frontend
            unset($item['preview_url']);

            return $item;
        });

        // 3. Update data Header
        return $header->update([
            'number'   => $dto->number,
            'email'    => $dto->email,
            'day_open' => $dto->day_open,
            'hot_sale' => $dto->hot_sale,
            'navbar'   => $dto->navbar->toArray(),
            'jumbotron'=> $processedJumbotron->toArray(),
            'footer'   => $dto->footer->toArray(),
        ]);
    }
}
