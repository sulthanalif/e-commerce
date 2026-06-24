<?php

namespace App\Http\Middleware;

use App\Models\Affiliate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackAffiliateReferral
{
    public function handle(Request $request, Closure $next): Response
    {
        // ponytail: first-click wins — ignore ?ref if cookie already set
        if ($request->has('ref') && ! $request->cookie('affiliate_ref')) {
            $code = $request->query('ref');
            $days = (int) \App\Models\StoreSetting::get('affiliate_cookie_days', 30);

            if (Affiliate::where('referral_code', $code)->where('status', 'active')->exists()) {
                cookie()->queue('affiliate_ref', $code, $days * 1440);
            }
        }

        return $next($request);
    }
}
