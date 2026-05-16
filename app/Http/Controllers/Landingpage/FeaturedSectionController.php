<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Section\FeaturedSectionRequest;
use App\Services\CategoryService;
use App\Services\FeaturedSectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FeaturedSectionController extends Controller
{
    public function __construct(
        private FeaturedSectionService $service,
        private CategoryService $categoryService,
    ){}

    public function index()
    {
        return Inertia::render('landingpage/FeaturedSection', [
            'featuredSection' => $this->service->getLatest(),
            'categories' => $this->categoryService->getCategoriesWithFeaturedProducts(),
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
