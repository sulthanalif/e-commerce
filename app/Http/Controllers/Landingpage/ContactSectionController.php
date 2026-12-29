<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\ContactSectionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ContactSectionController extends Controller implements HasMiddleware
{
    public function __construct(private ContactSectionService $service) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-contact-page', only: ['index']),
            new Middleware('can:landingpage-contact-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/Contact', [
            'data' => $this->service->getOrCreate(),
            // Terpisah dari data halaman, yang ikut terkirim ke pengunjung.
            'formEmail'  => StoreSetting::get('contact_form_email', ''),
            'storeEmail' => StoreSetting::get('store_email', ''),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'hero_title'     => 'required|string|max:255',
            'hero_subtitle'  => 'nullable|string|max:500',
            'info_title'     => 'required|string|max:255',
            'info_desc'      => 'nullable|string|max:500',
            // Nomor & pesan WhatsApp-nya sendiri diatur terpusat di
            // Setelan → Profil Toko; di sini cuma keterangan barisnya.
            'whatsapp_label' => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:30',
            'email'          => 'nullable|email|max:100',
            'address'        => 'nullable|string|max:500',
            'maps_link'      => 'nullable|string|max:500',
            'social_links'          => 'nullable|array',
            'social_links.*.icon'   => 'required|string|max:60',
            'social_links.*.link'   => 'required|string|max:500',
            'hours'          => 'nullable|array',
            'hours.*.day'    => 'required|string|max:50',
            'hours.*.time'   => 'required|string|max:50',
            'form_title'     => 'required|string|max:255',
            'form_desc'      => 'nullable|string|max:500',
            'contact_form_email' => 'nullable|email|max:100',
            'topics'         => 'nullable|array',
            'topics.*.icon'  => 'nullable|string|max:60',
            'topics.*.label' => 'required|string|max:60',
        ]);

        try {
            if (array_key_exists('contact_form_email', $validated)) {
                StoreSetting::set('contact_form_email', $validated['contact_form_email'] ?? '');
                unset($validated['contact_form_email']);
            }
            $this->service->update($validated);
            return back()->with('success', 'Halaman Kontak berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('ContactSection update failed: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menyimpan data.');
        }
    }
}
