<?php

namespace App\Dto\Category;

use Illuminate\Http\UploadedFile;

readonly class UpdateCategoryDto
{
    public readonly ?string $parent_id;
    public readonly string $name;
    public readonly ?UploadedFile $image;
    public readonly string $description;
    public readonly bool $is_active;
    public readonly ?string $icon;


    public function __construct(
        public array $data
    ) {
        $this->parent_id = $this->data['parent_id'] ?? null;
        $this->name = $this->data['name'];
        $this->image = $this->data['image'] ?? null;
        $this->description = $this->data['description'] ?? '';
        $this->is_active = $this->data['is_active'] ?? false;
        $this->icon = $this->data['icon'] ?? null;
    }
}
