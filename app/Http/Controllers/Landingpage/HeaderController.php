<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Header\HeaderRequest;
use App\Models\Header;
use App\Services\HeaderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class HeaderController extends Controller
{
    public function __construct(
        private HeaderService $headerService,
    ){}

    public function index()
    {
        return Inertia::render('landingpage/Header', [
            'header' => $this->headerService->dataHeader(),
        ]);
    }

    public function update(HeaderRequest $request, Header $header)
    {
        try {
            // Jalankan update melalui service dengan membawa DTO
            $this->headerService->update($header, $request->toDto());

            return redirect()->back()->with('success', 'Berhasil mengupdate tampilan istana, Yang Mulia! 👑');
        } catch (\Throwable $th) {
            Log::error('Error updating header: ' . $th->getMessage());

            return redirect()->back()->with('error', 'Gagal mengupdate header: ' . $th->getMessage());
        }
    }
}
