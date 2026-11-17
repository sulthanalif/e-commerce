<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Jobs\WarmCatalogThumbs;
use App\Models\Appearance;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\StoreSetting;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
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

    // Batas produk per file. Terukur lokal: 426 produk bergambar = ±145 MB memori dan ±26 detik.
    // Ribuan produk sekaligus melewati batas memori/waktu hosting (demo: 2.991 produk -> error 500).
    private const MAX_PRODUCTS = ['grid' => 400, 'table' => 600];

    public static function middleware(): array
    {
        return [new Middleware('can:product-page')];
    }

    public function index()
    {
        // Satu kali per 30 menit cukup; thumbnail yang sudah ada dilewati.
        // Jalan di proses yang sama setelah halaman terkirim, jadi tidak butuh queue worker.
        if (Cache::add('catalog-thumbs-warming', true, now()->addMinutes(30))) {
            WarmCatalogThumbs::dispatchAfterResponse();
        }

        // Jumlah produk per kategori/brand untuk modal pilih filter
        $count = fn (string $col) => Product::query()->selectRaw("$col, count(*) as total")->groupBy($col)->pluck('total', $col);
        $byCategory = $count('category_id');
        $byBrand    = $count('brand_id');

        return Inertia::render('master/product/Catalog', [
            'categories' => Category::orderBy('name')->get(['id', 'name'])
                ->each(fn ($c) => $c->products_count = $byCategory[$c->id] ?? 0),
            'brands'     => Brand::orderBy('name')->get(['id', 'name'])
                ->each(fn ($b) => $b->products_count = $byBrand[$b->id] ?? 0),
            'discounts'  => Discount::withCount('items')->orderByDesc('start_date')->get(['id', 'title', 'start_date', 'end_date', 'is_active']),
            'storeName'  => StoreSetting::get('store_name', config('app.name')),
            'storeContact' => self::storeContact(),
            // Baru dikirim saat modal pilih produk pertama kali dibuka
            'products'   => Inertia::optional(fn () => Product::query()
                ->with(['category:id,name', 'brand:id,name', 'images' => fn ($q) => $q->orderBy('order')])
                ->orderBy('name')
                ->get(['id', 'name', 'product_code', 'category_id', 'brand_id', 'is_active'])
                ->map(fn (Product $p) => [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'product_code'  => $p->product_code,
                    'category_id'   => $p->category_id,
                    'brand_id'      => $p->brand_id,
                    'is_active'     => $p->is_active,
                    'category_name' => $p->category?->name ?? '-',
                    'brand_name'    => $p->brand?->name,
                    'image'         => ImageHandler::firstImagePath($p->images) ?: null,
                ])),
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
            ->header('X-Catalog-Shown', (string) min($limit, $products->count()))
            ->header('X-Catalog-Max', (string) $this->maxProducts($o));
    }

    public function download(Request $request)
    {
        // ponytail: render sinkron. Pindahkan ke queue job kalau katalog ribuan produk mulai timeout.
        set_time_limit(300);

        $o        = $this->options($request);
        $products = $this->products($o);
        $max      = $this->maxProducts($o);

        if ($products->count() > $max) {
            return response()->json([
                'message' => "Katalog berisi {$products->count()} produk, maksimal {$max} per file. Persempit dengan filter kategori, brand, diskon, atau pilih produk tertentu.",
            ], 422);
        }

        $name = 'Katalog-' . str($o['title'])->slug() . '-' . now()->format('Y-m-d') . '.pdf';

        return $this->pdf($o, $products)->download($name);
    }

    /** Kontak toko dari setelan, dipakai sebagai isian awal form dan cadangan kalau tidak dikirim. */
    private static function storeContact(): array
    {
        return [
            'wa'      => (string) (StoreSetting::get('whatsapp_number') ?: config('whatsapp.number')),
            'phone'   => (string) StoreSetting::get('store_phone'),
            'email'   => (string) StoreSetting::get('store_email'),
            'address' => (string) StoreSetting::get('store_address'),
        ];
    }

    private function maxProducts(array $o): int
    {
        return self::MAX_PRODUCTS[$o['layout'] === 'table' ? 'table' : 'grid'];
    }

    private function options(Request $request): array
    {
        $v = $request->validate([
            'category_ids'   => ['nullable', 'array'],
            'category_ids.*' => ['string'],
            'brand_ids'      => ['nullable', 'array'],
            'brand_ids.*'    => ['string'],
            'discount_ids'   => ['nullable', 'array'],
            'discount_ids.*' => ['string'],
            'product_ids'    => ['nullable', 'array'],
            'product_ids.*'  => ['string'],
            'stock'          => ['nullable', 'in:hide,label,show'],
            'paper'          => ['nullable', 'in:a4,folio,letter,a5'],
            'orientation'    => ['nullable', 'in:portrait,landscape'],
            'layout'         => ['nullable', 'in:grid2,grid3,grid4,table'],
            'sort'           => ['nullable', 'in:name,price_asc,price_desc'],
            'title'          => ['nullable', 'string', 'max:80'],
            'theme'          => ['nullable', 'in:klasik,promo,minimal'],
            'contact_wa'      => ['nullable', 'string', 'max:30'],
            'contact_phone'   => ['nullable', 'string', 'max:30'],
            'contact_email'   => ['nullable', 'email', 'max:100'],
            'contact_address' => ['nullable', 'string', 'max:200'],
        ], [], [
            'contact_wa' => 'WhatsApp kontak', 'contact_phone' => 'telepon kontak',
            'contact_email' => 'email kontak', 'contact_address' => 'alamat kontak',
        ]);

        // Field terkirim tapi kosong = sengaja tidak dicetak. Tidak terkirim = pakai kontak toko.
        $contact = [];
        foreach (self::storeContact() as $key => $default) {
            $contact[$key] = $request->has("contact_{$key}") ? trim((string) ($v["contact_{$key}"] ?? '')) : $default;
        }

        return [
            'category_ids'     => $v['category_ids'] ?? [],
            'brand_ids'        => $v['brand_ids'] ?? [],
            'discount_ids'     => $v['discount_ids'] ?? [],
            'product_ids'      => $v['product_ids'] ?? [],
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
            'show_discount'    => $request->boolean('show_discount', true),
            'show_variants'    => $request->boolean('show_variants', true),
            'show_desc'        => $request->boolean('show_desc'),
            'show_code'        => $request->boolean('show_code'),
            'show_qr'          => $request->boolean('show_qr', true),
            'cover'            => $request->boolean('cover', true),
            'contact'          => $contact,
        ];
    }

    private function products(array $o): Collection
    {
        $hideEmpty = $o['stock'] === 'hide';
        $promoIds  = $o['discount_ids'];
        // Diskon dipilih: hanya produk/varian yang ikut diskon itu, dan harganya memakai diskon itu
        // walau event belum mulai (katalog bisa disiapkan sebelum promo jalan). Tanpa pilihan: diskon aktif hari ini.
        $inPromo   = fn ($q) => $q->whereIn('discount_id', $promoIds);

        $products = Product::query()
            ->when(! $o['include_inactive'], fn ($q) => $q->where('is_active', true))
            ->when($o['category_ids'], fn ($q, $ids) => $q->whereIn('category_id', $ids))
            ->when($o['brand_ids'], fn ($q, $ids) => $q->whereIn('brand_id', $ids))
            ->when($o['product_ids'], fn ($q, $ids) => $q->whereIn('id', $ids))
            ->when($hideEmpty, fn ($q) => $q->whereHas('skus', fn ($s) => $s->where('stock', '>', 0)))
            ->when($promoIds, fn ($q) => $q->whereHas('skus.discountItems', $inPromo))
            ->with([
                'category:id,name',
                'brand:id,name',
                'images',
                'skus' => fn ($q) => $q
                    ->when($hideEmpty, fn ($s) => $s->where('stock', '>', 0))
                    ->when($promoIds, fn ($s) => $s->whereHas('discountItems', $inPromo))
                    ->with(['attributeValues.attribute', 'discountItems' => $promoIds ? $inPromo : fn ($d) => $d->active()]),
            ])
            ->get()
            ->map(fn (Product $p) => $this->row($p, $o['show_discount']))
            ->filter(fn ($r) => $r['variants']->isNotEmpty());

        $sorted = match ($o['sort']) {
            'price_asc'  => $products->sortBy('price'),
            'price_desc' => $products->sortByDesc('price'),
            default      => $products->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
        };

        // sortBy stabil, jadi urutan di atas tetap terjaga di dalam tiap kategori.
        return ($o['group_category'] ? $sorted->sortBy('category', SORT_NATURAL | SORT_FLAG_CASE) : $sorted)->values();
    }

    private function row(Product $p, bool $showDiscount): array
    {
        $variants = $p->skus->map(function ($sku) use ($showDiscount) {
            $raw   = (float) $sku->price;
            // SKU bisa ikut lebih dari satu diskon terpilih: pakai harga termurah.
            $final = $showDiscount ? $sku->appliedDiscount()?->applyTo($raw) : null;
            $label = $sku->attributeValues->map(fn ($av) => $av->value)->filter()->implode(' / ');

            return [
                'label'    => $label ?: null, // tanpa atribut: jangan tampilkan kode SKU sebagai nama varian
                'price'    => $final !== null && $final < $raw ? $final : $raw,
                'original' => $final !== null && $final < $raw ? $raw : null,
                'stock'    => (int) $sku->stock,
            ];
        })->sortBy('price')->values();

        $cheapest  = $variants->first();
        $imagePath = ImageHandler::firstImagePath($p->images);

        return [
            'id'       => $p->id,
            'active'   => (bool) $p->is_active, // halaman detail hanya untuk produk aktif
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

    /** QR PNG ke halaman detail produk, di-cache per URL. */
    public static function qr(string $url): ?string
    {
        $dest = storage_path('app/catalog-thumbs/qr-' . md5($url) . '.png');
        if (! is_file($dest)) {
            try {
                File::ensureDirectoryExists(dirname($dest));
                (new Writer(new GDLibRenderer(180, 1)))->writeFile($url, $dest);
            } catch (\Throwable $e) {
                Log::warning('Catalog QR gagal: ' . $url . ' ' . $e->getMessage());
                return null;
            }
        }

        return $dest;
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
            ->map(fn ($p) => [
                'image' => $p['image'] ? self::thumb($p['image']) : null,
                'qr'    => $o['show_qr'] && $p['active'] ? self::qr(route('product.detail', $p['id'])) : null,
            ] + $p);

        [, , $w, $h] = CPDF::$PAPER_SIZES[$o['paper']];
        $pageH = $o['orientation'] === 'landscape' ? $w : $h;

        $appearance = Appearance::latest()->first();
        // Logo aplikasi, kalau belum diisi pakai ikon aplikasi (yang juga dipakai sidebar admin).
        $logoPath   = $appearance?->logo_app ?: $appearance?->icon_app;
        $logo       = $logoPath ? storage_path('app/public/' . $logoPath) : null;

        $storeName  = StoreSetting::get('store_name', config('app.name'));
        $storePhone = $o['contact']['phone'] ?: $o['contact']['wa'];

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
            'promos'   => $o['discount_ids'] ? Discount::whereIn('id', $o['discount_ids'])->orderBy('start_date')->get(['title', 'start_date', 'end_date']) : collect(),
            'store'    => [
                'name'    => $storeName,
                ...$o['contact'],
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
