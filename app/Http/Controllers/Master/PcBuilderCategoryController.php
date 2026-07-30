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
            ->with('components.category:id,name')
            ->withCount(['packages' => fn ($q) => $q->whereNull('user_id')])
            ->withCount('components')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('master/PcBuilderCategory', [
            'categories' => $categories,
            'filters'    => ['search' => $search],
            // Sumber pilihan komponen: kategori produk yang sudah ada.
            'productCategories' => \App\Models\Category::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $category = PcBuilderCategory::create($data);
        $this->syncComponents($category, $request);
        ActivityLog::record('pc-builder-category', 'create', "Membuat kategori builder: {$data['name']}");

        return back()->with('success', 'Kategori builder berhasil ditambahkan.');
    }

    public function update(Request $request, PcBuilderCategory $pcBuilderCategory)
    {
        $data = $this->validated($request, $pcBuilderCategory->id);

        $pcBuilderCategory->update($data);
        $this->syncComponents($pcBuilderCategory, $request);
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
            'name'                 => ['required', 'string', 'max:100', Rule::unique('pc_builder_categories', 'name')->ignore($ignoreId)],
            'description'          => ['nullable', 'string', 'max:1000'],
            'is_active'            => ['required', 'boolean'],
            'components'           => ['array'],
            'components.*.category_id' => ['required', 'string', 'exists:categories,id'],
            'components.*.is_multi'    => ['boolean'],
        ]);
    }

    /**
     * Tulis ulang daftar komponen sesuai urutan yang dikirim form.
     *
     * `slot_key` dipertahankan untuk kategori yang sudah terdaftar — nilainya tersimpan
     * di `pc_package_items.component_slot`, jadi menggantinya akan memutus paket dan
     * build pelanggan yang sudah ada. Kategori baru dapat kunci dari slug namanya.
     */
    private function syncComponents(PcBuilderCategory $category, Request $request): void
    {
        if (! $request->has('components')) {
            return;
        }

        $rows = collect($request->input('components', []));

        \Illuminate\Support\Facades\DB::transaction(function () use ($category, $rows) {
            $existingKeys = $category->components()
                ->pluck('slot_key', 'category_id');

            $names = \App\Models\Category::whereIn('id', $rows->pluck('category_id'))
                ->pluck('name', 'id');

            $used  = [];
            $order = 0;

            foreach ($rows as $row) {
                $categoryId = $row['category_id'];

                $slotKey = $existingKeys[$categoryId]
                    ?? $this->uniqueSlotKey((string) ($names[$categoryId] ?? $categoryId), $used);

                $used[] = $slotKey;

                \App\Models\PcBuilderCategoryComponent::updateOrCreate(
                    ['builder_category_id' => $category->id, 'category_id' => $categoryId],
                    [
                        'slot_key'   => $slotKey,
                        'sort_order' => $order++,
                        'is_multi'   => (bool) ($row['is_multi'] ?? false),
                    ],
                );
            }

            $category->components()
                ->whereNotIn('category_id', $rows->pluck('category_id'))
                ->delete();
        });

        // Daftar komponen halaman publik di-cache 10 menit — tanpa ini perubahan
        // admin baru terlihat setelah cache itu kedaluwarsa.
        \App\Services\PcPackageService::flushProductOptionsCache();
    }

    /** @param  array<int,string>  $used  kunci yang sudah dipakai dalam sync ini */
    private function uniqueSlotKey(string $name, array $used): string
    {
        $base = \Illuminate\Support\Str::slug($name) ?: 'slot';
        $key  = $base;
        $i    = 2;

        while (in_array($key, $used, true)) {
            $key = $base . '-' . $i++;
        }

        return $key;
    }
}
