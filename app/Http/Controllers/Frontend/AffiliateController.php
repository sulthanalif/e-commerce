<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\AffiliateSection;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateController extends Controller
{
    public function index(): Response
    {
        $section = AffiliateSection::first();
        $enabled = (bool) StoreSetting::get('affiliate_enabled', false);
        $user    = auth()->user();

        return Inertia::render('frontend/Affiliate', [
            'section'        => $section,
            'enabled'        => $enabled,
            'userAffiliate'  => $user?->affiliate ? ['status' => $user->affiliate->status] : null,
            'clipperRate'    => (int) StoreSetting::get('clipper_rate_per_thousand', 5000),
            'clipperMinViews'=> (int) StoreSetting::get('clipper_min_views', 1000),
        ]);
    }

    public function registerForm(): Response
    {
        abort_if(! (bool) StoreSetting::get('affiliate_enabled', false), 404);

        $user = auth()->user();
        if ($user?->affiliate) {
            return Inertia::render('frontend/AffiliateRegister', [
                'existing' => ['status' => $user->affiliate->status],
            ]);
        }

        return Inertia::render('frontend/AffiliateRegister', [
            'existing' => null,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        abort_if(! (bool) StoreSetting::get('affiliate_enabled', false), 404);

        $user = auth()->user();

        if ($user->affiliate) {
            return back()->withErrors(['general' => 'Kamu sudah terdaftar sebagai affiliate.']);
        }

        $data = $request->validate([
            'nik'                  => 'required|string|digits:16|unique:affiliates,nik',
            'bio'                  => 'nullable|string|max:500',
            'bank_name'            => 'nullable|string|max:100',
            'bank_account_number'  => 'nullable|string|max:50',
            'bank_account_name'    => 'nullable|string|max:100',
        ]);

        $code = $this->generateUniqueCode($user->name);

        $user->affiliate()->create(array_merge($data, [
            'referral_code' => $code,
            'status'        => 'pending',
        ]));

        return redirect()->route('affiliate.landing')
            ->with('success', 'Pendaftaran affiliate berhasil! Kami akan meninjau permohonanmu.');
    }

    private function generateUniqueCode(string $name): string
    {
        $attempts = 0;
        do {
            if (++$attempts > 10) {
                $code = strtoupper(Str::random(8));
            } else {
                $code = strtoupper(Str::slug(Str::words($name, 1, '')) . Str::random(4));
            }
        } while (Affiliate::where('referral_code', $code)->exists());

        return $code;
    }
}
