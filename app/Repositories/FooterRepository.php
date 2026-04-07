<?php

namespace App\Repositories;

use App\Interfaces\FooterRepositoryInterface;
use App\Models\Footer;

class FooterRepository implements FooterRepositoryInterface
{
    public function getLatest(): ?Footer
    {
        return Footer::first();
    }

    public function update(array $data): Footer
    {
        return Footer::updateOrCreate(
            ['id' => 1],
            $data
        );
    }
}
