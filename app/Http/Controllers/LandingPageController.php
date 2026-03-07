<?php

namespace App\Http\Controllers;

use App\Services\LandingPageService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LandingPageController extends Controller
{
    public function __construct(
        private LandingPageService $landingPageService,
    ){}

    public function index()
    {
        return Inertia::render('frontend/Index', [
            'categories' => $this->landingPageService->getAllCategories(),
            'latestProducts' => $this->landingPageService->getLatestProducts(10),
            'featuredProducts' => $this->landingPageService->getFeaturedProducts(5),
        ]);
    }
}