<?php

namespace App\Repositories;

use App\Dto\Category\StoreCategoryDto;
use App\Dto\Category\UpdateCategoryDto;
use App\Interfaces\CategoryRepositoryInterface;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CategoryRepository implements CategoryRepositoryInterface
{
    public function getCategories(?string $search, int $perPage)
    {
        $query = Category::with('parent')
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });

        return $query->paginate($perPage);
    }

    public function getParents()
    {
        return Category::with('parent')
            ->get();
    }

    public function findById(string $id)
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
                'description' => $dto->description,
                'is_active' => $dto->is_active,
                'icon' => $dto->icon,
            ]);
        });
    }

    public function updateCategory(UpdateCategoryDto $dto, string $id, string $slug, ?string $imagePath)
    {
        return DB::transaction(function () use ($dto, $id, $slug, $imagePath) {
            $category = $this->findById($id);

            $category->update([
                'slug' => $slug,
                'parent_id' => $dto->parent_id,
                'name' => $dto->name,
                'image' => $imagePath,
                'description' => $dto->description,
                'is_active' => $dto->is_active,
                'icon' => $dto->icon,
            ]);
        });
    }

    public function deleteCategory(string $id)
    {
        $category = $this->findById($id);

        return $category->delete();
    }

    public function getAllCategories()
    {
        return Category::with('parent')->where('is_active', true)->get();
    }

    public function getCategoriesWhereNullParent()
    {
        return Category::whereNull('parent_id')->where('is_active', true)->get();
    }

    public function getCategoriesWithFeaturedProducts()
    {
        $counts = Product::where('is_featured', true)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as products_count')
            ->groupBy('category_id')
            ->pluck('products_count', 'category_id');

        return Category::whereIn('id', $counts->keys())
            ->where('is_active', true)
            ->get(['id', 'name'])
            ->map(function ($cat) use ($counts) {
                $cat->products_count = $counts[$cat->id] ?? 0;
                return $cat;
            });
    }
}
