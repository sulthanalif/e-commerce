<?php

namespace App\Dto\Pc;

use Illuminate\Support\Collection;

readonly class GamingPcDto
{
    public string $hero_title;
    public string $hero_description;
    public string $configurator_title;
    public Collection $stats;
    public Collection $budgets;
    public Collection $usages;
    public mixed $background_image;
    public mixed $pc_image;

    public function __construct(array $data)
    {
        $this->hero_title         = $data['hero_title'];
        $this->hero_description   = $data['hero_description'];
        $this->configurator_title = $data['configurator_title'];

        // Membungkus array ke dalam Collection
        $this->stats   = collect($data['stats']);
        $this->budgets = collect($data['budgets']);
        $this->usages  = collect($data['usages']);

        // Media bisa berisi UploadedFile atau String (path lama)
        $this->background_image = $data['background_image'] ?? null;
        $this->pc_image         = $data['pc_image'] ?? null;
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
            'budgets'            => $this->budgets->toArray(),
            'usages'             => $this->usages->toArray(),
            'background_image'   => $this->background_image,
            'pc_image'           => $this->pc_image,
        ];
    }
}
