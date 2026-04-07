<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Footer\FooterRequest;
use App\Services\FooterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FooterController extends Controller
{
    public function  __construct(
        private FooterService $footerService
    ){}

    public function index()
    {
        $brands = [
            ['id' => 1, 'name' => 'Brand A'],
            ['id' => 2, 'name' => 'Brand B'],
            ['id' => 3, 'name' => 'Brand C'],
        ];

        return Inertia::render('landingpage/Footer', [
            'footer' => $this->footerService->getLatest(),
            'brands' => $brands,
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
