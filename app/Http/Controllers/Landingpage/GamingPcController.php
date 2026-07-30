<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pc\GamingPcRequest;
use App\Services\GamingPcService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class GamingPcController extends Controller implements HasMiddleware
{
    public function __construct(
        private GamingPcService $service,
    ){}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-gaming-pc-page', only: ['index']),
            new Middleware('can:landingpage-gaming-pc-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/GamingPc', [
            'gamingPc' => $this->service->dataGamingPc(),
            // Preview widget membaca master yang sama dengan halaman publik.
            'budgetTiers'  => \App\Models\PcBudgetTier::active()->get(['key', 'title', 'icon']),
            'packageTypes' => \App\Models\PcPackageType::active()->get(['key', 'title', 'icon']),
        ]);
    }

    public function update(GamingPcRequest $request)
    {
        try {
            $this->service->update($request->toDto());

            return redirect()->back()->with('success', 'Berhasil mengupdate tampilan');
        } catch (\Throwable $th) {
            Log::error('Error updating Gaming PC data: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Gagal mengupdate tampilan');
        }
    }
}
