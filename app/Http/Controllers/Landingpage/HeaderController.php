<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Header\HeaderRequest;
use App\Models\Header;
use App\Services\HeaderService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class HeaderController extends Controller implements HasMiddleware
{
    public function __construct(
        private HeaderService $headerService,
    ){}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-header-page', only: ['index']),
            new Middleware('can:landingpage-header-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/Header', [
            'header' => $this->headerService->dataHeader(),
        ]);
    }

    public function update(HeaderRequest $request)
    {
        try {
            $header = $this->headerService->dataHeader();
            $this->headerService->update($header, $request->toDto());

            return redirect()->back()->with('success', 'Berhasil mengupdate tampilan istana, Yang Mulia! 👑');
        } catch (\Throwable $th) {
            Log::error('Error updating header: ' . $th->getMessage());

            return redirect()->back()->with('error', 'Gagal mengupdate header: ' . $th->getMessage());
        }
    }
}
