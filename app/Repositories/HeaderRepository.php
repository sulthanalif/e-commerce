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
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return Header::create($data);
    }
}
