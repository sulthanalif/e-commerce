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
        $header = Header::firstOrCreate([], [
            'number'    => '0812-8009-7479',
            'email'     => 'info@jayapc.com',
            'day_open'  => 'Senin–Sabtu 09.00–18.00 WIB',
            'hot_sale'  => [],
            'navbar'    => [],
            'jumbotron' => [],
            'stats'     => [],
            'footer'    => [],
        ]);

        // Jaring pengaman untuk baris yang terlanjur tersimpan dengan kunci
        // tidak berurut sebelum perbaikan di update(). Tanpa ini, frontend
        // menerima object dan slider jatuh ke slide bawaan.
        foreach (['navbar', 'jumbotron', 'stats', 'footer'] as $key) {
            if (is_array($header->{$key})) {
                $header->{$key} = array_values($header->{$key});
            }
        }

        return $header;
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
                    width: 2400,
                    quality: 90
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
            // values() wajib: toArray() pada Collection mempertahankan kuncinya.
            // Begitu admin menghapus atau menggeser urutan slide, kuncinya jadi
            // tidak berurut (mis. 1,0,2) dan PHP menyerialkannya sebagai OBJECT
            // JSON, bukan array. Di frontend `.length` jadi undefined dan slider
            // diam-diam jatuh ke slide bawaan — banner yang sudah di-upload
            // tidak muncul sama sekali.
            'navbar'    => $dto->navbar->values()->toArray(),
            'navbar_style' => $dto->navbar_style,
            'jumbotron' => $processedJumbotron->values()->toArray(),
            'stats'     => $dto->stats->values()->toArray(),
            'footer'    => $dto->footer->values()->toArray(),
        ]);
    }
}
