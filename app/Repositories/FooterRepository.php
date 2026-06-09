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
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return Footer::create($data);
    }
}
