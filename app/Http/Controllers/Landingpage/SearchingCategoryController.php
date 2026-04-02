<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\SearchingCategoryRequest;
use App\Services\SearchingCategoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SearchingCategoryController extends Controller
{
    public function __construct(
        private SearchingCategoryService $service
    ){}

    public function index()
    {
        return Inertia::render('landingpage/SearchingCategory', [
            'searchingCategory' => $this->service->index()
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
