<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Services\HeaderService;
use Illuminate\Http\Request;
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
}
