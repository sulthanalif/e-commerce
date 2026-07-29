<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PcBuilderCategory;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PcBuilderCategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:pc-builder-category-page', only: ['index']),
            new Middleware('can:pc-builder-category-create', only: ['store']),
            new Middleware('can:pc-builder-category-edit', only: ['update']),
            new Middleware('can:pc-builder-category-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search  = $request->input('search');
        $perPage = (int) $request->input('per_page', 10);

        $categories = PcBuilderCategory::query()
            ->withCount(['packages' => fn ($q) => $q->whereNull('user_id')])
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('master/PcBuilderCategory', [
            'categories' => $categories,
            'filters'    => ['search' => $search],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        PcBuilderCategory::create($data);
        ActivityLog::record('pc-builder-category', 'create', "Membuat kategori builder: {$data['name']}");

        return back()->with('success', 'Kategori builder berhasil ditambahkan.');
    }

    public function update(Request $request, PcBuilderCategory $pcBuilderCategory)
    {
        $data = $this->validated($request, $pcBuilderCategory->id);

        $pcBuilderCategory->update($data);
        ActivityLog::record('pc-builder-category', 'update', "Mengubah kategori builder: {$data['name']}");

        return back()->with('success', 'Kategori builder berhasil diperbarui.');
    }

    public function destroy(PcBuilderCategory $pcBuilderCategory)
    {
        // Aturan kompatibilitasnya ikut terhapus (cascade), jadi jangan sampai
        // kategori yang masih dipakai paket hilang tanpa peringatan.
        $used = $pcBuilderCategory->packages()->whereNull('user_id')->count();
        if ($used > 0) {
            return back()->with('error', "Kategori masih dipakai {$used} paket PC. Pindahkan paketnya dulu.");
        }

        $name = $pcBuilderCategory->name;
        $pcBuilderCategory->delete();
        \App\Services\PcPackageService::flushProductOptionsCache();
        ActivityLog::record('pc-builder-category', 'delete', "Menghapus kategori builder: {$name}");

        return back()->with('success', 'Kategori builder berhasil dihapus.');
    }

    private function validated(Request $request, ?string $ignoreId = null): array
    {
        return $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('pc_builder_categories', 'name')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['required', 'boolean'],
        ]);
    }
}
