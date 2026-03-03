<?php

namespace App\Dto\Category;

use Illuminate\Http\UploadedFile;

readonly class UpdateCategoryDto
{
    public readonly ?int $parent_id;
    public readonly string $name;
    public readonly ?UploadedFile $image;

    public function __construct(
        public array $data
    ) {
        $this->parent_id = $this->data['parent_id'] ?? null;
        $this->name = $this->data['name'];
        $this->image = $this->data['image'] ?? null;
    }
}