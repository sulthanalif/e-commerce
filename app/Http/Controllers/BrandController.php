<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Brand\BrandRequest;
use App\Models\ActivityLog;
use App\Services\BrandService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class BrandController extends Controller implements HasMiddleware
{
    public function __construct(
        private BrandService $service
    ) {}

    public static function middleware(): array
    {
        return [
            // Hak akses disesuaikan dengan pola Brand
            new Middleware('can:brand-page', only: ['index']),
            new Middleware('can:brand-create', only: ['store']),
            new Middleware('can:brand-edit', only: ['update']),
            new Middleware('can:brand-delete', only: ['destroy']),
        ];
    }

    /**
     * Menampilkan daftar brand dengan fitur pencarian dan paginasi.
     */
    public function index(Request $request)
    {
        // Mengambil keyword pencarian dari request
        $search  = $request->input('search');
        $perPage = (int) $request->input('per_page', 10);
        $brands  = $this->service->getBrands($search, $perPage);

        return Inertia::render('master/Brand', [
            'brands' => $brands,
            'filters' => [
                'search' => $search
            ]
        ]);
    }

    /**
     * Menyimpan brand baru ke dalam istana digital.
     */
    public function store(BrandRequest $request)
    {
        try {
            $this->service->storeBrand($request->toDto());
            ActivityLog::record('brand', 'create', "Membuat brand: {$request->name}", null, null, $request->name);
            return redirect()->back()->with('success', 'Brand partner berhasil ditambahkan');
        } catch (\Throwable $th) {
            Log::error('Error when create brand: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menambahkan brand partner');
        }
    }

    public function update(BrandRequest $request, string $id)
    {
        try {
            $this->service->updateBrand($request->toDto(), $id);
            ActivityLog::record('brand', 'update', "Mengubah brand: {$request->name}", null, $id, $request->name);
            return redirect()->back()->with('success', 'Data brand berhasil diperbarui');
        } catch (\Throwable $th) {
            Log::error('Error when update brand: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui data brand');
        }
    }

    public function destroy(string $id)
    {
        try {
            $this->service->deleteBrand($id);
            ActivityLog::record('brand', 'delete', "Menghapus brand ID: {$id}", null, $id);
            return redirect()->back()->with('success', 'Brand telah dihapus dari barisan');
        } catch (\Throwable $th) {
            Log::error('Error when delete brand: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus brand partner');
        }
    }
}
