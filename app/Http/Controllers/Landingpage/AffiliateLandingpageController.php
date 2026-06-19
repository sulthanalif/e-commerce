<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Models\AffiliateSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateLandingpageController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-landing-page'),
        ];
    }

    public function index(): Response
    {
        $section = AffiliateSection::firstOrNew([]);

        return Inertia::render('landingpage/Affiliate', [
            'section' => $section,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_title'           => 'required|string|max:255',
            'hero_subtitle'        => 'nullable|string',
            'cta_text'             => 'required|string|max:100',
            'is_active'            => 'boolean',
            'benefits'             => 'nullable|array',
            'benefits.*.icon'      => 'nullable|string',
            'benefits.*.title'     => 'required|string',
            'benefits.*.description' => 'nullable|string',
            'how_to_register'      => 'nullable|array',
            'how_to_register.*.step'        => 'required|integer',
            'how_to_register.*.title'       => 'required|string',
            'how_to_register.*.description' => 'nullable|string',
            'how_commission_works' => 'nullable|array',
            'how_commission_works.*.step'        => 'required|integer',
            'how_commission_works.*.title'       => 'required|string',
            'how_commission_works.*.description' => 'nullable|string',
            'how_to_withdraw'      => 'nullable|array',
            'how_to_withdraw.*.step'        => 'required|integer',
            'how_to_withdraw.*.title'       => 'required|string',
            'how_to_withdraw.*.description' => 'nullable|string',
            'faq'                  => 'nullable|array',
            'faq.*.question'       => 'required|string',
            'faq.*.answer'         => 'required|string',
        ]);

        $section = AffiliateSection::firstOrNew([]);
        $section->fill($data)->save();

        return back()->with('success', 'Halaman affiliate berhasil diperbarui.');
    }
}
