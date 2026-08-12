<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Services\HelpSupportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class HelpSupportController extends Controller implements HasMiddleware
{
    public function __construct(private HelpSupportService $service) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-help-support-page', only: ['index']),
            new Middleware('can:landingpage-help-support-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/HelpSupport', [
            'data' => $this->service->getOrCreate(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'hero_title'        => 'required|string|max:255',
            'hero_subtitle'     => 'required|string|max:255',
            'is_team_online'    => 'boolean',
            'open_time'         => 'nullable|string|max:5',
            'close_time'        => 'nullable|string|max:5',
            'online_label'      => 'required|string|max:100',
            // Diatur terpusat di Settings -> Profil Toko; kolomnya dibiarkan
            // ada supaya data lama tidak hilang, tapi tidak lagi dikirim form.
            'whatsapp_number'   => 'nullable|string|max:20',
            'whatsapp_message'  => 'nullable|string|max:500',
            'whatsapp_cta_label'=> 'required|string|max:100',
            'whatsapp_cta_desc' => 'required|string|max:150',
            'phone_number'      => 'required|string|max:30',
            'email_address'     => 'required|email|max:100',
            'faq'               => 'nullable|array',
            'faq.*.question'    => 'nullable|string|max:255',
            'faq.*.answer'      => 'nullable|string|max:1000',
            'footer_text'       => 'nullable|string|max:255',
        ]);

        try {
            $this->service->update($validated);
            return back()->with('success', 'Help & Support berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('HelpSupport update failed: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menyimpan data.');
        }
    }
}
