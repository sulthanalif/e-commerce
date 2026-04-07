<?php

namespace App\Dto\Brand;

use Illuminate\Http\UploadedFile;

readonly class BrandDto
{
    public string $name;
    public ?UploadedFile $logo;
    public ?string $description;
    public bool $is_active;
    public int $order;

    public function __construct(array $data)
    {
        $this->name         = $data['name'];
        $this->logo         = $data['logo'] ?? null;
        $this->description  = $data['description'] ?? null;
        $this->is_active    = (bool) $data['is_active'];
        $this->order        = (int) $data['order'];
    }

    /**
     * Konversi ke array untuk penyimpanan database (tanpa logo).
     * Logo akan ditangani secara terpisah oleh ImageHandler di Service.
     */
    public function toArray(): array
    {
        return [
            'name'        => $this->name,
            'description' => $this->description,
            'is_active'   => $this->is_active,
            'order'       => $this->order,
        ];
    }
}
