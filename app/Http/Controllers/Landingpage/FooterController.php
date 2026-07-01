<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Footer\FooterRequest;
use App\Services\BrandService;
use App\Services\FooterService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FooterController extends Controller implements HasMiddleware
{
    public function  __construct(
        private FooterService $footerService,
        private BrandService $brandService
    ){}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-footer-page', only: ['index']),
            new Middleware('can:landingpage-footer-edit', only: ['update']),
        ];
    }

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
