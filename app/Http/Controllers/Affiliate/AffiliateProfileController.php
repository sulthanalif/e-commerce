<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AffiliateProfileController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-dashboard'),
        ];
    }

    public function update(Request $request): RedirectResponse
    {
        $affiliate = auth()->user()->affiliate;
        abort_if(! $affiliate, 404);

        $data = $request->validate([
            'bio'                  => 'nullable|string|max:500',
            'bank_name'            => 'nullable|string|max:100',
            'bank_account_number'  => 'nullable|string|max:50',
            'bank_account_name'    => 'nullable|string|max:100',
        ]);

        $affiliate->update($data);

        return back()->with('success', 'Profil affiliate berhasil diperbarui.');
    }
}
