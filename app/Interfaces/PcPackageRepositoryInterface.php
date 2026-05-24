<?php

namespace App\Interfaces;

use App\Models\PcPackage;

interface PcPackageRepositoryInterface
{
    public function getAll(string $search = '', int $perPage = 10);
    public function findById(string $id): PcPackage;
    public function create(array $data): PcPackage;
    public function update(PcPackage $package, array $data): PcPackage;
    public function delete(PcPackage $package): void;
    public function getAllForBuilder();
}
