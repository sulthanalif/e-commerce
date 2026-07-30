<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bentuk rakitan PC (PC, PC Mini, PC AIO). Menentukan aturan kompatibilitas
 * mana yang berlaku, dan mengelompokkan paket PC Builder.
 */
class PcBuilderCategory extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function packages(): HasMany
    {
        return $this->hasMany(PcPackage::class, 'builder_category_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(PcBuilderCategoryComponent::class, 'builder_category_id')
            ->orderBy('sort_order');
    }

    /**
     * Slot komponen yang berlaku untuk kategori builder ini.
     *
     * @return array<int, array{key: string, categories: array<int, string>, multi: bool, label: string}>
     */
    public function slotDefs(): array
    {
        $components = $this->relationLoaded('components')
            ? $this->components
            : $this->components()->with('category:id,name')->get();

        if ($components->isEmpty()) {
            return self::legacySlotDefs();
        }

        return $components
            ->filter(fn ($c) => $c->category !== null)
            ->map(fn ($c) => [
                'key'        => $c->slot_key,
                'categories' => [$c->category->name],
                'multi'      => $c->is_multi,
                'label'      => $c->category->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Jalur cadangan untuk kategori builder yang belum dikonfigurasi — mis. baru dibuat
     * admin. Satu-satunya tempat aturan 8 slot lama masih hidup di sisi server.
     *
     * @return array<int, array{key: string, categories: array<int, string>, multi: bool, label: string}>
     */
    public static function legacySlotDefs(): array
    {
        return collect(PcPackage::SLOT_CATEGORIES)
            ->map(fn (array $categories, string $key) => [
                'key'        => $key,
                'categories' => $categories,
                'multi'      => in_array($key, PcPackage::MULTI_SLOTS, true),
                'label'      => $categories[0],
            ])
            ->values()
            ->all();
    }
}
