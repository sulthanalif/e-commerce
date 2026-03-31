<?php

namespace App\Http\Controllers;

use App\Services\HeaderService;
use App\Services\LandingPageService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LandingPageController extends Controller
{
    public function __construct(
        private HeaderService $headerService,
    ){}

    public function index()
    {
        // return Inertia::render('frontend/Index', [
        //     'header' => $this->headerService->dataHeader(),
        // ]);

        return response()->json([
            'header' => $this->headerService->dataHeader(),
        ]);
    }
}
