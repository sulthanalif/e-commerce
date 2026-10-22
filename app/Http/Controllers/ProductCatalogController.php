<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Jobs\WarmCatalogThumbs;
use App\Models\Appearance;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Adapter\CPDF;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Laravel\Facades\Image;
use Inertia\Inertia;

class ProductCatalogController extends Controller implements HasMiddleware
{
    // Preview hanya merender produk secukupnya untuk ±2 halaman supaya cepat.
    private const PREVIEW_ROWS = 4;

    public static function middleware(): array
    {
        return [new Middleware('can:product-page')];
    }

    public function index()
    {
        // Satu job per 30 menit cukup; thumbnail yang sudah ada dilewati.
        if (Cache::add('catalog-thumbs-warming', true, now()->addMinutes(30))) {
            WarmCatalogThumbs::dispatch();
        }

        return Inertia::render('master/product/Catalog', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands'     => Brand::orderBy('name')->get(['id', 'name']),
            'storeName'  => StoreSetting::get('store_name', config('app.name')),
        ]);
    }

    public function preview(Request $request)
    {
        $o        = $this->options($request);
        $products = $this->products($o);
        $limit    = $o['layout'] === 'table' ? 30 : $this->columns($o['layout']) * self::PREVIEW_ROWS;

        return $this->pdf($o, $products, $limit)
            ->stream('preview.pdf')
            ->header('X-Catalog-Total', (string) $products->count())
            ->header('X-Catalog-Shown', (string) min($limit, $products->count()));
    }

    public function download(Request $request)
    {
        // ponytail: render sinkron. Pindahkan ke queue job kalau katalog ribuan produk mulai timeout.
        set_time_limit(300);

        $o    = $this->options($request);
        $name = 'Katalog-' . str($o['title'])->slug() . '-' . now()->format('Y-m-d') . '.pdf';

        return $this->pdf($o, $this->products($o))->download($name);
    }

    private function options(Request $request): array
    {
        $v = $request->validate([
            'category_ids'   => ['nullable', 'array'],
            'category_ids.*' => ['string'],
            'brand_ids'      => ['nullable', 'array'],
            'brand_ids.*'    => ['string'],
            'stock'          => ['nullable', 'in:hide,label,show'],
            'paper'          => ['nullable', 'in:a4,folio,letter,a5'],
            'orientation'    => ['nullable', 'in:portrait,landscape'],
            'layout'         => ['nullable', 'in:grid2,grid3,grid4,table'],
            'sort'           => ['nullable', 'in:name,price_asc,price_desc'],
            'title'          => ['nullable', 'string', 'max:80'],
            'theme'          => ['nullable', 'in:klasik,promo,minimal'],
        ]);

        return [
            'category_ids'     => $v['category_ids'] ?? [],
            'brand_ids'        => $v['brand_ids'] ?? [],
            'stock'            => $v['stock'] ?? 'hide',
            'paper'            => $v['paper'] ?? 'a4',
            'orientation'      => $v['orientation'] ?? 'portrait',
            'layout'           => $v['layout'] ?? 'grid3',
            'sort'             => $v['sort'] ?? 'name',
            'title'            => trim($v['title'] ?? '') ?: 'Katalog Produk',
            'theme'            => $v['theme'] ?? 'klasik',
            'include_inactive' => $request->boolean('include_inactive'),
            'group_category'   => $request->boolean('group_category', true),
            'show_price'       => $request->boolean('show_price', true),
            'show_variants'    => $request->boolean('show_variants', true),
            'show_desc'        => $request->boolean('show_desc'),
            'show_code'        => $request->boolean('show_code'),
            'cover'            => $request->boolean('cover', true),
        ];
    }

    private function products(array $o): Collection
    {
        $hideEmpty = $o['stock'] === 'hide';

        $products = Product::query()
            ->when(! $o['include_inactive'], fn ($q) => $q->where('is_active', true))
            ->when($o['category_ids'], fn ($q, $ids) => $q->whereIn('category_id', $ids))
            ->when($o['brand_ids'], fn ($q, $ids) => $q->whereIn('brand_id', $ids))
            ->when($hideEmpty, fn ($q) => $q->whereHas('skus', fn ($s) => $s->where('stock', '>', 0)))
            ->with([
                'category:id,name',
                'brand:id,name',
                'images',
                'skus' => fn ($q) => $q
                    ->when($hideEmpty, fn ($s) => $s->where('stock', '>', 0))
                    ->with(['attributeValues.attribute', 'discountItems' => fn ($d) => $d->active()]),
            ])
            ->get()
            ->map(fn (Product $p) => $this->row($p))
            ->filter(fn ($r) => $r['variants']->isNotEmpty());

        $sorted = match ($o['sort']) {
            'price_asc'  => $products->sortBy('price'),
            'price_desc' => $products->sortByDesc('price'),
            default      => $products->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
        };

        // sortBy stabil, jadi urutan di atas tetap terjaga di dalam tiap kategori.
        return ($o['group_category'] ? $sorted->sortBy('category', SORT_NATURAL | SORT_FLAG_CASE) : $sorted)->values();
    }

    private function row(Product $p): array
    {
        $variants = $p->skus->map(function ($sku) {
            $raw   = (float) $sku->price;
            $di    = $sku->discountItems->first();
            $label = $sku->attributeValues->map(fn ($av) => $av->value)->filter()->implode(' / ');

            return [
                'label'    => $label ?: $sku->sku_code,
                'price'    => $di ? $di->applyTo($raw) : $raw,
                'original' => $di ? $raw : null,
                'stock'    => (int) $sku->stock,
            ];
        })->sortBy('price')->values();

        $cheapest  = $variants->first();
        $imagePath = ImageHandler::firstImagePath($p->images);

        return [
            'name'     => $p->name,
            'code'     => $p->product_code,
            'category' => $p->category?->name ?? 'Lainnya',
            'brand'    => $p->brand?->name,
            'desc'     => $p->short_description,
            'image'    => $imagePath, // diubah jadi thumbnail di pdf(), hanya untuk produk yang dirender
            'price'    => $cheapest['price'] ?? 0,
            'original' => $cheapest['original'] ?? null,
            'stock'    => $variants->sum('stock'),
            'variants' => $variants,
        ];
    }

    /**
     * Foto asli (WebP 800px) membuat PDF besar dan lambat. Pakai JPEG kecil yang di-cache,
     * di-key dari path + waktu ubah file supaya foto yang diganti ikut diperbarui.
     */
    public static function thumb(string $path): ?string
    {
        $src = storage_path('app/public/' . $path);
        if (! is_file($src)) return null;

        $dest = storage_path('app/catalog-thumbs/' . md5($path . filemtime($src)) . '.jpg');
        if (! is_file($dest)) {
            try {
                File::ensureDirectoryExists(dirname($dest));
                Image::read($src)->scaleDown(width: 360, height: 360)->toJpeg(78)->save($dest);
            } catch (\Throwable $e) {
                Log::warning('Catalog thumb gagal: ' . $path . ' ' . $e->getMessage());
                return null;
            }
        }

        return $dest;
    }

    /** @param int|null $limit preview: render sebagian produk, tapi sampul tetap memakai angka total. */
    private function pdf(array $o, Collection $all, ?int $limit = null)
    {
        $products = ($limit ? $all->take($limit) : $all)
            ->map(fn ($p) => ['image' => $p['image'] ? self::thumb($p['image']) : null] + $p);

        [, , $w, $h] = CPDF::$PAPER_SIZES[$o['paper']];
        $pageH = $o['orientation'] === 'landscape' ? $w : $h;

        $appearance = Appearance::latest()->first();
        $logo       = $appearance?->logo_app ? storage_path('app/public/' . $appearance->logo_app) : null;

        $storeName  = StoreSetting::get('store_name', config('app.name'));
        $storePhone = StoreSetting::get('store_phone') ?: (StoreSetting::get('whatsapp_number') ?: '');

        // dompdf menyimpan metrik font Inter di sini; folder ini tidak ikut di repo.
        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::loadView('product-catalog', [
            'o'        => $o,
            'groups'   => $o['group_category'] ? $products->groupBy('category') : collect(['' => $products]),
            'columns'  => $this->columns($o['layout']),
            'pageH'    => $pageH,
            'total'    => $all->count(),
            'discounted' => $all->whereNotNull('original')->count(),
            'categories' => $all->countBy('category'),
            'hero'     => $products->whereNotNull('image')->take(3)->values(),
            'store'    => [
                'name'    => $storeName,
                'address' => StoreSetting::get('store_address'),
                'phone'   => StoreSetting::get('store_phone'),
                'email'   => StoreSetting::get('store_email'),
                'wa'      => StoreSetting::get('whatsapp_number') ?: config('whatsapp.number'),
                'logo'    => $logo && is_file($logo) ? $logo : null,
            ],
        ])->setPaper($o['paper'], $o['orientation']);

        $pdf->render();
        $this->drawHeaderFooter($pdf->getDomPDF()->getCanvas(), $o, $storeName, $storePhone, $logo && is_file($logo) ? $logo : null, $products->isNotEmpty());

        return $pdf;
    }

    private function drawHeaderFooter($canvas, array $o, string $storeName, string $footNote, ?string $logo, bool $hasBack): void
    {
        $title = $o['title'] . ' · ' . now()->locale('id')->translatedFormat('j M Y');
        // Sampul (halaman pertama) dan penutup (halaman terakhir) tidak diberi header/footer.
        $skipFirst = $o['cover'] ? 1 : 0;
        $skipLast  = $o['cover'] && $hasBack ? 1 : 0;
        $theme     = $o['theme'];
        [$lw, $lh] = $logo ? getimagesize($logo) : [0, 0];

        $rgb   = fn (string $hex) => array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        $navy  = $rgb('#1E3A8A');
        $line  = ['klasik' => $navy, 'promo' => $rgb('#F97316'), 'minimal' => $rgb('#CBD5E1')][$theme];
        $width = ['klasik' => 1.5, 'promo' => 2, 'minimal' => 0.6][$theme];
        $gray  = $rgb('#64748B');

        $canvas->page_script(function ($page, $count, $c, $fm) use ($title, $skipFirst, $skipLast, $storeName, $footNote, $logo, $lw, $lh, $theme, $navy, $line, $width, $gray, $rgb) {
            if ($page <= $skipFirst || $page > $count - $skipLast) return;

            $w    = $c->get_width();
            $h    = $c->get_height();
            $x    = 28;
            $bold = $fm->getFont('Inter', 'bold') ?? $fm->getFont('DejaVu Sans', 'bold');
            $reg  = $fm->getFont('Inter') ?? $fm->getFont('DejaVu Sans');

            $tx = $x;
            if ($logo && $lh > 0) {
                $logoH = 16;
                $logoW = $logoH * $lw / $lh;
                $c->image($logo, $x, 18, $logoW, $logoH);
                $tx = $x + $logoW + 7;
            }
            $c->text($tx, 21, $storeName, $bold, 9, $navy);
            $c->text($w - $x - $fm->getTextWidth($title, $reg, 7), 23, $title, $reg, 7, $gray);
            $c->line($x, 41, $w - $x, 41, $line, $width);
            if ($theme === 'klasik') {
                $c->line($x, 41, $x + 40, 41, $rgb('#F97316'), 3);
            }

            $num = 'Halaman ' . ($page - $skipFirst) . ' dari ' . ($count - $skipFirst - $skipLast);
            $c->line($x, $h - 34, $w - $x, $h - 34, $rgb('#E2E8F0'), 0.6);
            $c->text($x, $h - 27, $footNote, $reg, 6.8, $gray);
            $c->text($w - $x - $fm->getTextWidth($num, $reg, 6.8), $h - 27, $num, $reg, 6.8, $gray);
        });
    }

    private function columns(string $layout): int
    {
        return ['grid2' => 2, 'grid3' => 3, 'grid4' => 4][$layout] ?? 1;
    }
}
