<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Http\Requests\PageRequest;
use App\Models\Page;
use App\Services\PageService;
use App\Services\ProductCardService;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PageController extends Controller
{
    public function __construct(private PageService $service, private ProductCardService $cards) {}

    public function index()
    {
        return Inertia::render('page-builder/Index', [
            'pages' => Page::latest('updated_at')->get(['id', 'title', 'slug', 'type', 'redirect_to', 'status', 'updated_at']),
        ]);
    }

    public function create(Request $request)
    {
        $view = $request->query('mode') === 'simple' ? 'page-builder/Simple' : 'page-builder/Edit';

        return Inertia::render($view, ['page' => null] + $this->editorProps());
    }

    public function store(PageRequest $request)
    {
        $page = $this->service->save(null, $request->validated(), $request->user());

        return redirect()->route('pages.edit', $page)->with('success', 'Halaman dibuat.');
    }

    public function edit(Request $request, Page $page)
    {
        $view = ! $request->boolean('builder') && self::isSimple($page) ? 'page-builder/Simple' : 'page-builder/Edit';

        return Inertia::render($view, ['page' => $page] + $this->editorProps());
    }

    /**
     * Halaman yang dibuat lewat form sederhana: hanya banner (hero) + satu blok produk, tanpa style.
     * Begitu admin menambah blok lain di builder lengkap, halaman otomatis dibuka di builder.
     */
    public static function isSimple(Page $page): bool
    {
        $types = array_column($page->blocks ?? [], 'type');
        $plain = collect($page->blocks ?? [])->every(fn ($b) => empty(array_filter((array) ($b['style'] ?? []))));

        return $page->type === Page::TYPE_PAGE && $plain && in_array($types, [['products'], ['hero', 'products']], true);
    }

    public function update(PageRequest $request, Page $page)
    {
        $this->service->save($page, $request->validated(), $request->user());

        return back()->with('success', 'Halaman disimpan.');
    }

    public function destroy(Page $page)
    {
        $this->service->delete($page);

        return redirect()->route('pages.index')->with('success', 'Halaman dihapus.');
    }

    public function duplicate(Page $page)
    {
        $copy = $this->service->duplicate($page);

        return redirect()->route('pages.edit', $copy)->with('success', 'Halaman diduplikat sebagai draft.');
    }

    public function preview(Page $page)
    {
        return Frontend\PageController::render($page);
    }

    /**
     * Pratinjau isi editor yang belum disimpan: data disimpan sementara di cache (1 jam),
     * lalu editor membuka URL GET-nya di tab baru. Lewat axios supaya CSRF selalu valid.
     */
    public function storeDraftPreview(Request $request)
    {
        $data = $request->validate(['page' => 'required|array'])['page'];
        $data['blocks'] = $this->service->normalizeBlocks((array) ($data['blocks'] ?? []), 'blocks', true);

        $key = (string) Str::uuid();
        Cache::put("page-preview:{$request->user()->id}:{$key}", $data, now()->addHour());

        return ['url' => route('pages.preview-draft.show', $key)];
    }

    public function showDraftPreview(Request $request, string $key)
    {
        $data = Cache::get("page-preview:{$request->user()->id}:{$key}");
        abort_unless(is_array($data), 404, 'Pratinjau sudah kedaluwarsa. Klik Pratinjau lagi dari editor.');

        $page = new Page(array_intersect_key($data, array_flip(['title', 'slug', 'type', 'redirect_to', 'meta_title', 'meta_description', 'layout'])));
        $page->status = Page::STATUS_DRAFT;
        $page->blocks = $data['blocks'];

        return Frontend\PageController::render($page);
    }

    /** Untuk panel blok Produk: hasil filter saat ini + produk yang dikecualikan, atau hasil pencarian. */
    public function products(Request $request)
    {
        if ($request->filled('q')) {
            $term = (string) $request->input('q');
            // Admin juga boleh mengetik kode SKU varian. Pencarian toko sengaja tidak memakai
            // sku_code (lihat Product::scopeSearchTerms), tapi di sini admin tahu kodenya.
            $bySku = $this->cards->query()
                ->whereHas('skus', fn ($s) => $s->where('sku_code', 'like', '%' . addcslashes($term, '%_\\') . '%'))
                ->limit(12)->get();
            $found = $bySku->concat($this->cards->query()->searchTerms($term)->limit(12)->get())
                ->unique('id')->take(12);

            return ['products' => $found->map(fn ($p) => $this->cards->card($p))->all()];
        }

        $props = (array) json_decode((string) $request->input('props'), true);
        $props = $this->service->normalizeBlocks([['type' => 'products', 'props' => $props]], 'props', false)[0]['props'];
        $excluded = ($props['exclude_ids'] ?? []) ? $this->service->resolveProducts(['source' => 'manual', 'product_ids' => $props['exclude_ids']]) : [];

        return ['products' => $this->service->resolveProducts($props), 'excluded' => $excluded];
    }

    public function uploadImage(Request $request)
    {
        $request->validate(['image' => 'required|image|max:4096']);

        return response()->json(['url' => '/storage/' . ImageHandler::upload($request->file('image'), 'pages', null, 1920, 85)]);
    }

    private function editorProps(): array
    {
        $parents = Category::whereNull('parent_id')->pluck('name', 'id');

        return [
            'canEditHtml' => request()->user()->hasRole('superadmin'),
            'categories'  => Category::where('is_active', true)->orderBy('name')->get(['id', 'name', 'parent_id'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->parent_id ? ($parents[$c->parent_id] ?? '') . ' › ' . $c->name : $c->name])
                ->sortBy('name')->values(),
            'brands'      => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
