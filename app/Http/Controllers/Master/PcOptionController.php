<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PcBudgetTier;
use App\Models\PcPackage;
use App\Models\PcPackageType;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Satu halaman dua tab untuk Budget Tier dan Kebutuhan. Keduanya berbentuk sama dan
 * sama-sama hanya mengisi pilihan di form paket + halaman /pc-builder, jadi digabung
 * supaya tidak perlu mendaftarkan dua set permission di tiga tempat.
 */
class PcOptionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:pc-option-page', only: ['index']),
            new Middleware('can:pc-option-create', only: ['storeTier', 'storeType']),
            new Middleware('can:pc-option-edit', only: ['updateTier', 'updateType']),
            new Middleware('can:pc-option-delete', only: ['destroyTier', 'destroyType']),
        ];
    }

    public function index()
    {
        return Inertia::render('master/PcOption', [
            'tiers' => PcBudgetTier::orderBy('sort_order')->get(),
            'types' => PcPackageType::orderBy('sort_order')->get(),
        ]);
    }

    // ── Budget tier ───────────────────────────────────────────────────────

    public function storeTier(Request $request)
    {
        $data = $this->validatedTier($request);

        PcBudgetTier::create($data);
        ActivityLog::record('pc-option', 'create', "Membuat budget tier: {$data['title']}");

        return back()->with('success', 'Budget tier berhasil ditambahkan.');
    }

    public function updateTier(Request $request, PcBudgetTier $tier)
    {
        // `key` tersimpan di pc_packages.budget_tier — menggantinya akan memutus paket
        // yang sudah ada, jadi diabaikan walau ikut terkirim.
        $data = $this->validatedTier($request, $tier->id);
        unset($data['key']);

        $tier->update($data);
        ActivityLog::record('pc-option', 'update', "Mengubah budget tier: {$tier->title}");

        return back()->with('success', 'Budget tier berhasil diperbarui.');
    }

    public function destroyTier(PcBudgetTier $tier)
    {
        if ($used = PcPackage::where('budget_tier', $tier->key)->count()) {
            return back()->with('error', "Tier masih dipakai {$used} paket PC. Pindahkan paketnya dulu.");
        }

        $title = $tier->title;
        $tier->delete();
        ActivityLog::record('pc-option', 'delete', "Menghapus budget tier: {$title}");

        return back()->with('success', 'Budget tier berhasil dihapus.');
    }

    // ── Kebutuhan / tipe paket ────────────────────────────────────────────

    public function storeType(Request $request)
    {
        $data = $this->validatedType($request);

        PcPackageType::create($data);
        ActivityLog::record('pc-option', 'create', "Membuat kebutuhan: {$data['title']}");

        return back()->with('success', 'Kebutuhan berhasil ditambahkan.');
    }

    public function updateType(Request $request, PcPackageType $type)
    {
        $data = $this->validatedType($request, $type->id);
        unset($data['key']);

        $type->update($data);
        ActivityLog::record('pc-option', 'update', "Mengubah kebutuhan: {$type->title}");

        return back()->with('success', 'Kebutuhan berhasil diperbarui.');
    }

    public function destroyType(PcPackageType $type)
    {
        if ($used = PcPackage::where('type', $type->key)->count()) {
            return back()->with('error', "Kebutuhan masih dipakai {$used} paket PC. Pindahkan paketnya dulu.");
        }

        $title = $type->title;
        $type->delete();
        ActivityLog::record('pc-option', 'delete', "Menghapus kebutuhan: {$title}");

        return back()->with('success', 'Kebutuhan berhasil dihapus.');
    }

    // ── Validasi ──────────────────────────────────────────────────────────

    private function validatedTier(Request $request, ?string $ignoreId = null): array
    {
        return $request->validate([
            'key'         => ['required', 'string', 'max:50', 'regex:/^[a-z0-9\-\+]+$/', Rule::unique('pc_budget_tiers', 'key')->ignore($ignoreId)],
            'title'       => ['required', 'string', 'max:100'],
            'label'       => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'tag'         => ['nullable', 'string', 'max:100'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'min_price'   => ['required', 'integer', 'min:0'],
            'max_price'   => ['nullable', 'integer', 'gt:min_price'],
            'sort_order'  => ['required', 'integer', 'min:0'],
            'is_active'   => ['required', 'boolean'],
        ], [
            'key.regex'     => 'Kunci hanya boleh huruf kecil, angka, tanda minus, dan plus — mis. 5-10jt.',
            'max_price.gt'  => 'Batas atas harus lebih besar dari batas bawah. Kosongkan kalau tier ini tanpa batas atas.',
        ]);
    }

    private function validatedType(Request $request, ?string $ignoreId = null): array
    {
        return $request->validate([
            'key'         => ['required', 'string', 'max:50', 'regex:/^[a-z0-9\-]+$/', Rule::unique('pc_package_types', 'key')->ignore($ignoreId)],
            'title'       => ['required', 'string', 'max:100'],
            'label'       => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'chips'       => ['array'],
            'chips.*'     => ['string', 'max:50'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'sort_order'  => ['required', 'integer', 'min:0'],
            'is_active'   => ['required', 'boolean'],
        ], [
            'key.regex' => 'Kunci hanya boleh huruf kecil, angka, dan tanda minus — mis. gaming.',
        ]);
    }
}
