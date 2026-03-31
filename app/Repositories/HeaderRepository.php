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
}
