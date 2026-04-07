<?php

namespace App\Interfaces;

use App\Models\Footer;

interface FooterRepositoryInterface
{
    public function getLatest(): ?Footer;
    public function update(array $data): Footer;
}
