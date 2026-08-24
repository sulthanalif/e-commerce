<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\SearchingCategoryRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Services\SearchingCategoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class SearchingCategoryController extends Controller implements HasMiddleware
{
    public function __construct(
        private SearchingCategoryService $service
    ){}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-searching-category-page', only: ['index']),
            new Middleware('can:landingpage-searching-category-edit', only: ['update']),
        ];
    }

    public function index()
    {
        $parentCategories = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->get()
            ->map(fn ($cat) => [
                'id'       => $cat->id,
                'name'     => $cat->name,
                'icon'     => $cat->icon,
                'children' => $cat->children->map(fn ($ch) => [
                    'id'   => $ch->id,
                    'name' => $ch->name,
                    'icon' => $ch->icon,
                ])->toArray(),
            ]);

        $brands = Brand::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'logo', 'slug']);

        return Inertia::render('landingpage/SearchingCategory', [
            'searchingCategory' => $this->service->index(),
            'parentCategories'  => $parentCategories,
            'brands'            => $brands,
        ]);
    }

    public function update(SearchingCategoryRequest $request)
    {
        try {
            $this->service->update($request->toDto());
            return redirect()->back()->with('success', 'Pengaturan Kategori Utama Berhasil Diperbarui!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'Terjadi kesalahan sistem.');
        }
    }
}
