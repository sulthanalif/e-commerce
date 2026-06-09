<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Section\FeaturedSectionRequest;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\FeaturedSectionService;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FeaturedSectionController extends Controller
{
    public function __construct(
        private FeaturedSectionService $service,
        private CategoryService $categoryService
    ) {}

    public function index()
    {
        $featuredSection = $this->service->getLatest();
        
        // Pastikan product_ids selalu sinkron dengan kolom is_featured di tabel products
        if ($featuredSection) {
            $featuredSection->product_ids = Product::where('is_featured', true)->pluck('id')->toArray();
        }

        return Inertia::render('landingpage/FeaturedSection', [
            'featuredSection' => $featuredSection,
            'categories' => $this->categoryService->getCategoriesWithActiveProducts(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'category_id']),
        ]);
    }

    public function update(FeaturedSectionRequest $request)
    {
        try {
            // Jalankan titah update melalui Service
            $this->service->update($request->toDto());

            return redirect()->back()->with('success', 'Pengaturan Produk Unggulan berhasil diperbarui');
        } catch (\Throwable $th) {
            Log::error('FeaturedSection Update Error: ' . $th->getMessage());

            return redirect()->back()->with('error', 'Gagal memperbarui pengaturan: ' . $th->getMessage());
        }
    }
}
