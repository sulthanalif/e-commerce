<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClipperSettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('settings/ClipperSetting', [
            'settings' => [
                'clipper_rate_per_thousand' => (int) StoreSetting::get('clipper_rate_per_thousand', 5000),
                'clipper_min_views'         => (int) StoreSetting::get('clipper_min_views', 1000),
                'clipper_youtube_api_key'   => StoreSetting::get('clipper_youtube_api_key', ''),
                'clipper_safe_browsing_key' => StoreSetting::get('clipper_safe_browsing_key', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'clipper_rate_per_thousand' => 'required|integer|min:0',
            'clipper_min_views'         => 'required|integer|min:0',
            'clipper_youtube_api_key'   => 'nullable|string|max:200',
            'clipper_safe_browsing_key' => 'nullable|string|max:200',
        ]);

        foreach ($data as $key => $value) {
            StoreSetting::set($key, $value);
        }

        return back()->with('success', 'Setelan Clipper berhasil disimpan.');
    }
}
