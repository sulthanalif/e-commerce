<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Services\PcBuilderSectionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class PcBuilderSectionController extends Controller implements HasMiddleware
{
    public function __construct(private PcBuilderSectionService $service) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-pc-builder-page', only: ['index']),
            new Middleware('can:landingpage-pc-builder-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/PcBuilderSection', [
            'data' => $this->service->getOrCreate(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'hero_badge'           => 'required|string|max:100',
            'hero_title'           => 'required|string|max:150',
            'hero_desc'            => 'nullable|string|max:500',
            'how_it_works'         => 'nullable|array|max:6',
            'how_it_works.*.title' => 'nullable|string|max:255',
            'how_it_works.*.desc'  => 'nullable|string|max:500',
            'faq'                  => 'nullable|array|max:12',
            'faq.*.question'       => 'nullable|string|max:255',
            'faq.*.answer'         => 'nullable|string|max:1000',
        ]);

        try {
            $this->service->update($validated);
            return back()->with('success', 'Konten PC Builder berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('PcBuilderSection update failed: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menyimpan data.');
        }
    }
}
