<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PcPackage extends Model
{
    use HasUlids;

    /**
     * Slot komponen → nama kategori produk. Satu-satunya sumber di sisi PHP;
     * padanannya di frontend ada di `resources/js/composables/usePcSlots.ts`.
     */
    public const SLOT_CATEGORIES = [
        'cpu'     => ['CPU'],
        'gpu'     => ['GPU'],
        'mobo'    => ['MOTHERBOARD'],
        'ram'     => ['RAM'],
        'ssd'     => ['STORAGE'],
        'psu'     => ['PSU & UPS'],
        'case'    => ['PC CASE'],
        'cooling' => ['KIPAS & HEATSINK'],
    ];

    /**
     * Slot yang boleh diisi lebih dari satu komponen berbeda — mis. Storage
     * SSD + HDD, atau dua keping RAM dengan varian berbeda. Slot lain tetap
     * satu komponen (tapi jumlahnya bisa >1 lewat `quantity`).
     */
    public const MULTI_SLOTS = ['ram', 'ssd'];

    protected $fillable = [
        'user_id',
        'builder_category_id',
        'name',
        'code',
        'type',
        'budget_tier',
        'badge',
        'description',
        'is_active',
        'enforce_compatibility',
        'order',
    ];

    protected $casts = [
        'is_active'              => 'boolean',
        'enforce_compatibility'  => 'boolean',
    ];

    public function items()
    {
        // Urut id (ULID = urut waktu buat) supaya beberapa item dalam satu slot
        // selalu tampil dengan urutan yang sama di setiap halaman.
        return $this->hasMany(PcPackageItem::class, 'package_id')->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function builderCategory()
    {
        return $this->belongsTo(PcBuilderCategory::class, 'builder_category_id');
    }
}
