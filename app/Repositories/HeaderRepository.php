<?php

namespace App\Repositories;

use App\Interfaces\HeaderRepositoryInterface;
use App\Models\Header;

class HeaderRepository implements HeaderRepositoryInterface
{
    public function dataHeader()
    {
        $header = Header::first();

        return $header;
    }

    public function update(array $data): Header
    {
        return Header::updateOrCreate(
            ['id' => 1], // Mengunci pada ID 1 agar data tidak beranak pinak
            $data
        );
    }
}
