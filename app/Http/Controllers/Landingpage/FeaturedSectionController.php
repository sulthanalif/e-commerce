<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Section\FeaturedSectionRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\FeaturedSectionService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FeaturedSectionController extends Controller implements HasMiddleware
{
    public function __construct(
        private FeaturedSectionService $service,
        private CategoryService $categoryService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-featured-section-page', only: ['index']),
            new Middleware('can:landingpage-featured-section-edit', only: ['update']),
        ];
    }

    public function index()
    {
        $featuredSection = $this->service->getLatest();
        
        // Pastikan product_ids selalu sinkron dengan kolom is_featured di tabel products
        if ($featuredSection) {
            $featuredSection->product_ids = Product::where('is_featured', true)->pluck('id')->toArray();

            // Buang ID basi (kategori terhapus, pin yang produknya sudah bukan unggulan).
            // Tidak terlihat di form, tapi ikut terkirim dan bikin validasi update selalu gagal.
            $featuredSection->category_ids = Category::whereIn('id', $featuredSection->category_ids ?? [])->pluck('id')->toArray();
            $featuredSection->pinned_product_ids = array_values(array_intersect(
                $featuredSection->pinned_product_ids ?? [],
                $featuredSection->product_ids
            ));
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
