<?php

namespace App\Services;

use App\Dto\Header\HeaderDto;
use App\Helpers\ImageHandler;
use App\Models\Header;
use Illuminate\Http\UploadedFile;

class HeaderService
{
    public function dataHeader()
    {
        return Header::firstOrCreate([]);
    }

    public function update(Header $header, HeaderDto $dto): bool
    {
        $oldJumbotron = $header->jumbotron ?? [];

        $processedJumbotron = $dto->jumbotron->map(function ($item, $index) use ($oldJumbotron) {
            $oldPath = $oldJumbotron[$index]['image'] ?? null;

            if (isset($item['image']) && $item['image'] instanceof UploadedFile) {
                $item['image'] = ImageHandler::upload(
                    file: $item['image'],
                    directory: 'landing/jumbotron',
                    oldPath: $oldPath,
                    width: 1200,
                    quality: 85
                );
            }

            unset($item['preview_url']);
            return $item;
        });

        return $header->update([
            'number'    => $dto->number,
            'email'     => $dto->email,
            'day_open'  => $dto->day_open,
            'hot_sale'  => $dto->hot_sale,
            'navbar'    => $dto->navbar->toArray(),
            'jumbotron' => $processedJumbotron->toArray(),
            'footer'    => $dto->footer->toArray(),
        ]);
    }
}
