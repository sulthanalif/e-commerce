<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Testimonial\TestimonialRequest;
use App\Services\TestimonialService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use PHPUnit\Metadata\Test;

class TestimonialController extends Controller implements HasMiddleware
{
    public function __construct(
        private TestimonialService $service,
    ){}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-testimonial-page', only: ['index']),
            new Middleware('can:landingpage-testimonial-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/Testimonial', [
            'data' => $this->service->getLatest(),
        ]);
    }

    public function update(TestimonialRequest $request)
    {
        try {
            $this->service->update($request->toDto());
            return back()->with('success', 'Testimoni dan statistik berhasil diperbarui!');
        } catch (\Exception $e) {
            Log::error('Error updating Testimonial: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat memperbarui data');
        }
    }
}
