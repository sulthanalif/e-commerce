<?php

namespace App\Services;

use App\Dto\Category\StoreCategoryDto;
use App\Dto\Category\UpdateCategoryDto;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public function getAllCategories()
    {
        return Category::with('parent')->where('is_active', true)->orderBy('name')->get();
    }

    public function getCategoriesWhereNullParent()
    {
        return Category::whereNull('parent_id')->where('is_active', true)->orderBy('name')->get();
    }

    public function getCategoriesWithActiveProducts()
    {
        $counts = Product::where('is_active', true)
            ->select('category_id', DB::raw('count(*) as total'))
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        return Category::whereIn('id', $counts->keys())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function ($cat) use ($counts) {
                $cat->products_count = $counts[$cat->id] ?? 0;
                return $cat;
            });
    }

    public function getCategories(Request $request)
    {
        $search  = $request->input('search', null);
        $perPage = (int) $request->input('per_page', 10);

        return Category::with('parent')
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getParents()
    {
        return Category::with(['parent' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();
    }

    // Kategori level 1: punya parent, tapi parent-nya sendiri tidak punya parent.
    public function getFirstLevelChildren()
    {
        return Category::whereHas('parent', fn ($q) => $q->whereNull('parent_id'))->orderBy('name')->get();
    }

    public function storeCategory(StoreCategoryDto $dto)
    {
        $slug = Str::slug($dto->name);

        return DB::transaction(function () use ($dto, $slug) {
            Category::create([
                'slug'        => $slug,
                'parent_id'   => $dto->parent_id,
                'name'        => $dto->name,
                'description' => $dto->description,
                'is_active'   => $dto->is_active,
                'icon'        => $dto->icon,
            ]);
        });
    }

    public function updateCategory(UpdateCategoryDto $dto, string $id)
    {
        $slug = Str::slug($dto->name);

        return DB::transaction(function () use ($dto, $id, $slug) {
            $category = Category::findOrFail($id);

            $category->update([
                'slug'        => $slug,
                'parent_id'   => $dto->parent_id,
                'name'        => $dto->name,
                'description' => $dto->description,
                'is_active'   => $dto->is_active,
                'icon'        => $dto->icon,
            ]);
        });
    }

    public function deleteCategory(string $id)
    {
        $category = Category::findOrFail($id);
        return $category->delete();
    }
}
