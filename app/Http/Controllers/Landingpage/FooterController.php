<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Footer\FooterRequest;
use App\Services\BrandService;
use App\Services\FooterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FooterController extends Controller
{
    public function  __construct(
        private FooterService $footerService,
        private BrandService $brandService
    ){}

    public function index()
    {
        return Inertia::render('landingpage/Footer', [
            'footer' => $this->footerService->getLatest(),
            'brands' => $this->brandService->getAllBrands(),
        ]);
    }

    public function update(FooterRequest $request)
    {
        try {
            $this->footerService->update($request->toDto());
            return redirect()->back()->with('success', 'Pondasi Footer Jaya PC berhasil diperbarui!');
        } catch (\Exception $e) {
            Log::error('Error updating footer: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui Footer');
        }
    }
}
