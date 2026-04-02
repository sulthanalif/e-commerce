<?php

namespace App\Interfaces;

interface HeaderRepositoryInterface
{
    public function dataHeader();
    public function update(array $data);
}
