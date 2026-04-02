<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pc\GamingPcRequest;
use App\Services\GamingPcService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class GamingPcController extends Controller
{
    public function __construct(
        private GamingPcService $service,
    ){}

    public function index()
    {
        return Inertia::render('landingpage/GamingPc', [
            'gamingPc' => $this->service->dataGamingPc(),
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
