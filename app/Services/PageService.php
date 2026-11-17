<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Page;
use App\Models\ProductSku;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PageService
{
    public function __construct(private ProductCardService $cards) {}

    // Props yang boleh disimpan per tipe blok. Key lain dibuang.
    public const BLOCK_PROPS = [
        'hero'    => ['image', 'title', 'subtitle', 'button_label', 'button_url', 'align', 'height', 'overlay', 'hide_text'],
        'text'    => ['html'],
        'image'   => ['src', 'alt', 'url', 'rounded'],
        'button'  => ['label', 'url', 'variant', 'align', 'new_tab'],
        'spacer'  => ['size'],
        'html'    => ['code'],
        'columns' => ['gap', 'stack'],
        'products' => [
            'title', 'source', 'category_ids', 'brand_ids', 'product_ids', 'exclude_ids',
            'on_sale', 'in_stock', 'sort', 'limit', 'per_row', 'more_label', 'more_url',
        ],
    ];

    // Props berupa daftar ID (ULID). Selain ini semua props harus skalar.
    private const ID_LIST_PROPS = ['category_ids', 'brand_ids', 'product_ids', 'exclude_ids'];
    public const MAX_PRODUCTS = 48;

    private const STYLE_KEYS = ['bg', 'py', 'hide', 'container'];
    private const MAX_COLUMNS = 4;

    public function save(?Page $page, array $data, User $actor): Page
    {
        if (($data['type'] ?? null) === Page::TYPE_PAGE) {
            $old = $page ? $this->htmlCodes($page->blocks ?? []) : [];
            $data['blocks'] = $this->normalizeBlocks($data['blocks'] ?? [], 'blocks', true);

            // Blok HTML mentah hanya boleh diubah superadmin; admin lain boleh menyimpan halaman selama isinya tidak berubah.
            if (! $actor->hasRole('superadmin') && array_diff($this->htmlCodes($data['blocks']), $old)) {
                throw ValidationException::withMessages(['blocks' => 'Hanya superadmin yang boleh menambah atau mengubah blok HTML.']);
            }
        } else {
            $data['blocks'] = $page?->blocks; // tidak dihapus saat sementara diubah jadi redirect
        }

        $isNew = ! $page;
        $page ??= new Page();
        $page->fill($data)->save();

        ActivityLog::record('page-builder', $isNew ? 'create' : 'update',
            ($isNew ? 'Membuat' : 'Mengubah') . " halaman /{$page->slug}", Page::class, $page->id, $page->title);

        return $page;
    }

    public function delete(Page $page): void
    {
        $page->delete();
        ActivityLog::record('page-builder', 'delete', "Menghapus halaman /{$page->slug}", Page::class, $page->id, $page->title);
    }

    public function duplicate(Page $page): Page
    {
        $copy = $page->replicate();
        $copy->title  = $page->title . ' (salinan)';
        $copy->slug   = $this->freeSlug($page->slug . '-salinan');
        $copy->status = Page::STATUS_DRAFT;
        $copy->save();

        ActivityLog::record('page-builder', 'create', "Menduplikat /{$page->slug} ke /{$copy->slug}", Page::class, $copy->id, $copy->title);

        return $copy;
    }

    /** Whitelist tipe, props, dan skema URL; kolom hanya boleh di level atas (satu tingkat bersarang). */
    public function normalizeBlocks(array $blocks, string $path, bool $allowColumns): array
    {
        $out = [];
        foreach (array_values($blocks) as $i => $block) {
            $at   = "{$path}.{$i}";
            $type = $block['type'] ?? null;

            if (! isset(self::BLOCK_PROPS[$type]) || ($type === 'columns' && ! $allowColumns)) {
                throw ValidationException::withMessages([$at => 'Tipe blok tidak valid.']);
            }

            $props = array_intersect_key((array) ($block['props'] ?? []), array_flip(self::BLOCK_PROPS[$type]));
            foreach ($props as $key => $value) {
                if (in_array($key, self::ID_LIST_PROPS, true)) {
                    $props[$key] = array_values(array_filter((array) $value, fn ($id) => is_string($id) && preg_match('/^[0-9A-Za-z]{26}$/', $id)));
                    if (count($props[$key]) > 500) {
                        throw ValidationException::withMessages(["{$at}.props.{$key}" => 'Terlalu banyak item.']);
                    }
                    continue;
                }
                if (! is_scalar($value) && $value !== null) {
                    throw ValidationException::withMessages(["{$at}.props.{$key}" => 'Nilai tidak valid.']);
                }
                if (in_array($key, ['url', 'button_url', 'image', 'src', 'more_url'], true) && ! $this->safeUrl((string) $value)) {
                    throw ValidationException::withMessages(["{$at}.props.{$key}" => 'Link harus diawali /, #, http(s)://, mailto:, atau tel:.']);
                }
            }

            $item = [
                'id'    => (string) ($block['id'] ?? bin2hex(random_bytes(6))),
                'type'  => $type,
                'props' => $props,
                'style' => array_intersect_key((array) ($block['style'] ?? []), array_flip(self::STYLE_KEYS)),
            ];

            if ($type === 'columns') {
                $cols = array_values((array) ($block['columns'] ?? []));
                if (count($cols) < 1 || count($cols) > self::MAX_COLUMNS) {
                    throw ValidationException::withMessages([$at => 'Jumlah kolom harus 1–' . self::MAX_COLUMNS . '.']);
                }
                $item['columns'] = array_map(fn ($col, $j) => [
                    'span'   => max(1, min(12, (int) ($col['span'] ?? 6))),
                    'blocks' => $this->normalizeBlocks((array) ($col['blocks'] ?? []), "{$at}.columns.{$j}.blocks", false),
                ], $cols, array_keys($cols));
            }

            $out[] = $item;
        }

        return $out;
    }

    /**
     * Isi produk untuk blok `products`.
     * - source=filter: produk aktif sesuai kategori/brand/promo/stok, dikurangi exclude_ids. Produk baru otomatis ikut.
     * - source=manual: product_ids sesuai urutan yang dipilih admin.
     */
    public function resolveProducts(array $props, ?int $limit = null): array
    {
        $limit ??= max(1, min(self::MAX_PRODUCTS, (int) ($props['limit'] ?? 8)));
        $q = $this->cards->query();

        if (($props['source'] ?? 'filter') === 'manual') {
            // Isinya boleh ID produk (kartu produk utuh) atau ID SKU (kartu satu varian),
            // dicampur dalam satu daftar supaya urutan pilihan admin tetap terjaga.
            $ids = array_slice($props['product_ids'] ?? [], 0, self::MAX_PRODUCTS);
            if (! $ids) return [];
            $skuOwner = ProductSku::whereIn('id', $ids)->pluck('product_id', 'id');
            $products = $q->whereIn('products.id', [...$ids, ...$skuOwner->values()])->get()->keyBy('id');

            return collect($ids)->map(function ($id) use ($skuOwner, $products) {
                if ($owner = $products[$skuOwner[$id] ?? null] ?? null) return $this->cards->skuCard($owner, $id);
                return ($p = $products[$id] ?? null) ? $this->cards->card($p) : null;
            })->filter()->values()->all();
        }

        if ($cats = $props['category_ids'] ?? []) {
            // Kategori induk ikut membawa produk dari sub-kategorinya.
            $cats = [...$cats, ...Category::whereIn('parent_id', $cats)->pluck('id')->all()];
            $q->inCategories(fn ($c) => $c->whereIn('categories.id', $cats));
        }
        if ($brands = $props['brand_ids'] ?? []) $q->inBrands(fn ($b) => $b->whereIn('brands.id', $brands));
        if ($ex = $props['exclude_ids'] ?? []) $q->whereNotIn('products.id', $ex);
        if (! empty($props['on_sale'])) $q->whereRaw(ProductCardService::onSaleExistsSql());
        if (! empty($props['in_stock'])) $q->whereHas('skus', fn ($s) => $s->where('stock', '>', 0));

        match ($props['sort'] ?? 'newest') {
            'price_asc'  => $q->orderBy('effective_price'),
            'price_desc' => $q->orderByDesc('effective_price'),
            'popular'    => $q->orderByDesc('sold_count'),
            'rating'     => $q->orderByDesc('reviews_avg_rating'),
            default      => $q->latest('products.created_at'),
        };

        return $q->limit($limit)->get()->map(fn ($p) => $this->cards->card($p))->all();
    }

    /** Tempelkan data produk live ke setiap blok `products` (tidak disimpan ke DB). */
    public function withProducts(array $blocks): array
    {
        foreach ($blocks as &$b) {
            if (($b['type'] ?? null) === 'products') $b['products'] = $this->resolveProducts($b['props'] ?? []);
            foreach ($b['columns'] ?? [] as $i => $col) {
                $b['columns'][$i]['blocks'] = $this->withProducts($col['blocks'] ?? []);
            }
        }
        return $blocks;
    }

    public function safeUrl(string $url): bool
    {
        return $url === '' || (bool) preg_match('~^(/|#|https?://|mailto:|tel:)~i', $url);
    }

    private function htmlCodes(array $blocks): array
    {
        $codes = [];
        foreach ($blocks as $b) {
            if (($b['type'] ?? null) === 'html') $codes[] = (string) ($b['props']['code'] ?? '');
            foreach ($b['columns'] ?? [] as $col) $codes = [...$codes, ...$this->htmlCodes($col['blocks'] ?? [])];
        }
        return $codes;
    }

    private function freeSlug(string $base): string
    {
        $slug = $base;
        for ($n = 2; Page::where('slug', $slug)->exists(); $n++) $slug = "{$base}-{$n}";
        return $slug;
    }
}
