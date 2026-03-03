<?php

namespace App\Repositories;

use App\Dto\Category\StoreCategoryDto;
use App\Dto\Category\UpdateCategoryDto;
use App\Interfaces\CategoryRepositoryInterface;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class CategoryRepository implements CategoryRepositoryInterface
{
    public function getCategories(?string $search, int $perPage)
    {
        $query = Category::when($search, function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%");
        });

        return $query->paginate($perPage);
    }

    public function getParents()
    {
        return Category::pluck('name', 'id')
            ->map(fn ($name, $id) => [
                'value' => $id,
                'label' => $name,
            ])
            ->values()
            ->toArray();
    }

    public function findById(int $id)
    {
        return Category::findOrFail($id);
    }

    public function storeCategory(StoreCategoryDto $dto, string $slug, ?string $imagePath)
    {
        return DB::transaction(function () use ($dto, $slug, $imagePath) {
            $category = Category::create([
                'slug' => $slug,
                'parent_id' => $dto->parent_id,
                'name' => $dto->name,
                'image' => $imagePath,
            ]);
        });
    }

    public function updateCategory(UpdateCategoryDto $dto, int $id, string $slug, ?string $imagePath)
    {
        return DB::transaction(function () use ($dto, $id, $slug, $imagePath) {
            $category = $this->findById($id);

            $category->update([
                'slug' => $slug,
                'parent_id' => $dto->parent_id,
                'name' => $dto->name,
                'image' => $imagePath,
            ]);
        });
    }

    public function deleteCategory(int $id)
    {
        $category = $this->findById($id);

        return $category->delete();
    }
}