<?php

namespace App\Imports\Concerns;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Kolom extra_categories / extra_brands: nama dipisah koma. Beda dengan kolom utama,
 * nama yang belum terdaftar tidak dibuat otomatis (salah ketik tidak boleh jadi
 * kategori baru di toko), cukup dicatat sebagai peringatan.
 */
trait SyncsExtraTaxonomy
{
    private function syncExtrasFromRow(Product $product, array $row, int $line): void
    {
        $product->syncExtras(
            $this->idsByNames(Category::class, $row['extra_categories'] ?? '', 'Kategori', $line),
            $this->idsByNames(Brand::class, $row['extra_brands'] ?? '', 'Brand', $line),
        );
    }

    private function idsByNames(string $model, string $csv, string $label, int $line): array
    {
        $names = array_values(array_unique(array_filter(array_map(
            fn ($n) => mb_strtolower(trim($n)), explode(',', $csv),
        ))));
        if (! $names) {
            return [];
        }

        $found = $model::whereIn(DB::raw('LOWER(name)'), $names)->pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower($name) => (string) $id]);

        if ($missing = array_diff($names, $found->keys()->all())) {
            $this->errors[] = "Baris {$line}: {$label} tambahan tidak ditemukan dan dilewati: " . implode(', ', $missing) . '.';
        }

        return $found->values()->all();
    }
}
