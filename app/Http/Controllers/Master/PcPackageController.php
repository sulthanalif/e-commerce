<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PcPackage;
use App\Models\Product;
use App\Models\ProductSku;
use App\Services\PcBuilderSectionService;
use App\Services\PcPackageService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PcPackageController extends Controller implements HasMiddleware
{
    public function __construct(
        private PcPackageService $service,
        private PcBuilderSectionService $sectionService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:pc-package-page', only: ['index']),
            new Middleware('can:pc-package-create', only: ['create', 'store', 'checkCode']),
            new Middleware('can:pc-package-edit', only: ['edit', 'update']),
            new Middleware('can:pc-package-delete', only: ['destroy']),
        ];
    }

    // Frontend: public PC Builder page
    public function builderIndex()
    {
        $raw      = $this->service->getAllForBuilder();
        $packages = $this->service->formatForBuilder($raw);
        $section  = $this->sectionService->getOrCreate();

        return Inertia::render('frontend/PcBuilder', compact('packages', 'section'));
    }

    public function index(Request $request)
    {
        $search  = $request->query('search', '');
        $perPage = (int) $request->query('per_page', 10);

        return Inertia::render('master/pc-packages/Index', [
            'packages' => $this->service->getAll($search, $perPage),
        ]);
    }

    public function create()
    {
        return Inertia::render('master/pc-packages/Form', [
            'products' => $this->productOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                          => 'required|string|max:150',
            'code'                          => ['required', 'string', 'min:5', 'max:15', 'regex:/^[A-Z0-9]+$/', Rule::unique('pc_packages', 'code')],
            'type'                          => 'required|in:gaming,kreator,office,workstation,bebas',
            'budget_tier'                   => 'required|in:0-3jt,3-5jt,5-10jt,10-20jt,20jt+',
            'badge'                         => 'nullable|string|max:50',
            'description'                   => 'nullable|string',
            'is_active'                     => 'required|boolean',
            'enforce_compatibility'         => 'required|boolean',
            'order'                         => 'required|integer|min:0',
            'items'                         => 'array',
            'items.*.component_slot'        => 'required|string',
            'items.*.product_sku_id'        => 'required|exists:product_skus,id',
        ]);

        $this->validateRequiredSlots($data['items'] ?? []);
        $this->service->create($data);
        ActivityLog::record('product', 'create', "Membuat paket PC: {$data['name']}", PcPackage::class, null, $data['name']);

        return redirect()->route('master.pc-packages.index')
            ->with('success', 'Paket PC berhasil ditambahkan.');
    }

    public function edit(PcPackage $pcPackage)
    {
        $package = $this->service->findById($pcPackage->id);

        $items = $package->items->map(fn ($i) => [
            'component_slot' => $i->component_slot,
            'product_sku_id' => $i->product_sku_id,
        ])->toArray();

        return Inertia::render('master/pc-packages/Form', [
            'package'  => array_merge($package->toArray(), ['items' => $items]),
            'products' => $this->productOptions(),
        ]);
    }

    public function update(Request $request, PcPackage $pcPackage)
    {
        $data = $request->validate([
            'name'                          => 'required|string|max:150',
            'code'                          => ['required', 'string', 'min:5', 'max:15', 'regex:/^[A-Z0-9]+$/', Rule::unique('pc_packages', 'code')->ignore($pcPackage->id)],
            'type'                          => 'required|in:gaming,kreator,office,workstation,bebas',
            'budget_tier'                   => 'required|in:0-3jt,3-5jt,5-10jt,10-20jt,20jt+',
            'badge'                         => 'nullable|string|max:50',
            'description'                   => 'nullable|string',
            'is_active'                     => 'required|boolean',
            'enforce_compatibility'         => 'required|boolean',
            'order'                         => 'required|integer|min:0',
            'items'                         => 'array',
            'items.*.component_slot'        => 'required|string',
            'items.*.product_sku_id'        => 'required|exists:product_skus,id',
        ]);

        $this->validateRequiredSlots($data['items'] ?? []);
        $this->service->update($pcPackage, $data);
        ActivityLog::record('product', 'update', "Mengubah paket PC: {$data['name']}", PcPackage::class, $pcPackage->id, $data['name']);

        return redirect()->route('master.pc-packages.index')
            ->with('success', 'Paket PC berhasil diperbarui.');
    }

    public function destroy(PcPackage $pcPackage)
    {
        $name = $pcPackage->name;
        $id   = $pcPackage->id;
        $this->service->delete($pcPackage);
        ActivityLog::record('product', 'delete', "Menghapus paket PC: {$name}", PcPackage::class, $id, $name);

        return redirect()->route('master.pc-packages.index')
            ->with('success', 'Paket PC berhasil dihapus.');
    }

    public function checkCode(Request $request)
    {
        $code    = strtoupper($request->string('code')->trim()->toString());
        $exclude = $request->string('exclude')->toString();

        $available = $code !== '' && ! PcPackage::where('code', $code)
            ->when($exclude, fn ($q) => $q->where('id', '!=', $exclude))
            ->exists();

        return response()->json(['available' => $available]);
    }

    private function validateRequiredSlots(array $items): void
    {
        $required = ['cpu', 'gpu', 'ram', 'ssd'];
        $submitted = array_column($items, 'component_slot');
        $missing   = array_diff($required, $submitted);

        if (!empty($missing)) {
            $labels = ['cpu' => 'CPU', 'gpu' => 'GPU', 'ram' => 'RAM', 'ssd' => 'Storage'];
            $names  = implode(', ', array_map(fn ($s) => $labels[$s], $missing));
            throw ValidationException::withMessages([
                'items' => "Komponen wajib belum dipilih: {$names}.",
            ]);
        }
    }

    private function productOptions(): array
    {
        return Product::where('is_active', true)
            ->with(['brand', 'category', 'skus.attributeValues', 'skus.image', 'images', 'compatibleProducts:id'])
            ->get()
            ->flatMap(fn ($p) => $p->skus->map(fn ($sku) => [
                'id'         => $sku->id,
                'product_id' => $p->id,
                'name'       => $p->name,
                'brand'      => $p->brand?->name ?? '',
                'category'   => $p->category?->name ?? '',
                'price'      => (float) $sku->price,
                'variant'    => $sku->attributeValues->map(fn ($av) => $av->value)->implode(', '),
                'image_url'  => $sku->image
                    ? '/storage/' . $sku->image->image_path
                    : ($p->images->first() ? '/storage/' . $p->images->first()->image_path : null),
                'specs'      => collect($p->specifications ?? [])
                    ->flatMap(fn ($section) => collect($section['rows'] ?? []))
                    ->map(fn ($row) => ['label' => $row['label'] ?? '', 'value' => $row['value'] ?? ''])
                    ->values()
                    ->toArray(),
                'compatible_product_ids' => $p->compatibleProducts->pluck('id')->values()->toArray(),
            ]))
            ->values()
            ->toArray();
    }
}
