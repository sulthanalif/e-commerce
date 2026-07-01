<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Us\WhyChooseUsRequest;
use App\Services\WhyChooseUsService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class WhyChooseUsController extends Controller implements HasMiddleware
{
    public function __construct(
        private WhyChooseUsService $service,
    ){}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-why-choose-us-page', only: ['index']),
            new Middleware('can:landingpage-why-choose-us-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/WhyChooseUs', [
            'data' => $this->service->getLatest(),
        ]);
    }

    public function update(WhyChooseUsRequest $request)
    {
        try {
            $this->service->update($request->toDto());
            return back()->with('success', 'Pilar Kepercayaan Jaya PC berhasil diperbarui! 👑');
        } catch (\Exception $e) {
            Log::error('Error updating WhyChooseUs: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat memperbarui data');
        }
    }
}
