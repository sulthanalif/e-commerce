<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Services\FeaturedSectionService;
use App\Services\FooterService;
use App\Services\HeaderService;
use App\Services\LandingPageService;
use App\Services\TestimonialService;
use App\Services\WhyChooseUsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LandingPageController extends Controller
{
    public function __construct(
        protected HeaderService $headerService,
        protected FeaturedSectionService $featuredService,
        protected WhyChooseUsService $whyChooseService,
        protected TestimonialService $testimonialService,
        protected FooterService $footerService
    ) {}

    public function index()
    {
        return Inertia::render('Frontend/Home', [
            'header'     => $this->headerService->getLatest(),
            'featured'   => $this->featuredService->getLatest(),
            'whyChoose'  => $this->whyChooseService->getLatest(),
            'testimonial'=> $this->testimonialService->getLatest(),
            'footer'     => $this->footerService->getLatest(),
            'brands'     => Brand::all(), // Kirim semua brand untuk Footer mapping
            'categories' => Category::whereNull('parent_id')->get(), // Untuk kategori grid
        ]);
    }
}
