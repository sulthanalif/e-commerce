<?php

namespace App\Dto\Pc;

use Illuminate\Support\Collection;

readonly class GamingPcDto
{
    public string $hero_title;
    public string $hero_description;
    public string $configurator_title;
    public Collection $stats;

    public function __construct(array $data)
    {
        $this->hero_title         = $data['hero_title'];
        $this->hero_description   = $data['hero_description'];
        $this->configurator_title = $data['configurator_title'];

        // Membungkus array ke dalam Collection
        $this->stats = collect($data['stats']);
    }

    /**
     * Mengonversi DTO kembali ke array untuk keperluan simpan database.
     */
    public function toArray(): array
    {
        return [
            'hero_title'         => $this->hero_title,
            'hero_description'   => $this->hero_description,
            'configurator_title' => $this->configurator_title,
            'stats'              => $this->stats->toArray(),
        ];
    }
}
