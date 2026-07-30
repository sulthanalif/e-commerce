import {
    SLOTS,
    SLOT_CATEGORIES,
    type PcSlotDef,
} from '@/composables/usePcSlots';
import { ref } from 'vue';

/** Bentuk minimum SKU yang dibutuhkan filter kompatibilitas. */
export interface CompatSku {
    id: string;
    product_id: string;
    category: string;
    compatible_product_ids?: string[];
}

const lower = (ids: string[] | undefined) =>
    (ids ?? [])
        .filter((id) => typeof id === 'string')
        .map((id) => id.toLowerCase());

/**
 * Filter opsi komponen berdasarkan `product_compatibilities`.
 *
 * Dipakai PC Builder ("Rakit Sendiri") dan halaman kustomisasi build di
 * Portfolio — sengaja satu tempat karena duplikasi daftar slot pernah bikin
 * bug (lihat catatan di usePcSlots.ts).
 *
 * @param allSkus   seluruh SKU kandidat (dari PcPackageService::productOptions)
 * @param selectedForSlot  SKU yang sedang terpilih di sebuah slot
 * @param slots     slot yang berlaku; dihilangkan = pakai delapan slot lama
 * @param slotCategories  kategori produk per slot; dihilangkan = peta lama
 */
export function usePcCompat<T extends CompatSku>(
    allSkus: () => T[],
    selectedForSlot: (slotKey: string) => T | undefined,
    slots: () => PcSlotDef[] = () => SLOTS,
    slotCategories: () => Record<string, string[]> = () => SLOT_CATEGORIES,
) {
    const enforce = ref(true);

    const baseOptionsForSlot = (slotKey: string): T[] => {
        const cats = slotCategories()[slotKey] ?? [];
        const all = allSkus();
        if (!cats.length) return all;
        return all.filter((s) =>
            cats.some((c) => s.category.toUpperCase() === c.toUpperCase()),
        );
    };

    /**
     * Slot lain yang benar-benar membatasi slot ini — yaitu yang daftar
     * kompatibelnya menyinggung minimal satu kandidat di slot ini. Slot yang
     * tidak menyinggung sama sekali diabaikan, supaya data kompatibilitas yang
     * belum lengkap tidak mengosongkan pilihan.
     */
    const restrictingSlots = (slotKey: string, base: T[]) => {
        const baseProductIds = new Set(
            base.map((s) => s.product_id?.toLowerCase()).filter(Boolean),
        );

        return slots()
            .filter((s) => s.key !== slotKey)
            .map((s) => ({ slot: s, sku: selectedForSlot(s.key) }))
            .filter((x): x is { slot: PcSlotDef; sku: T } => !!x.sku)
            .filter((x) =>
                lower(x.sku.compatible_product_ids).some((id) =>
                    baseProductIds.has(id),
                ),
            );
    };

    /** Kandidat harus kompatibel dengan SEMUA slot yang membatasi. */
    const matching = (base: T[], restricting: { sku: T }[]) =>
        base.filter((s) => {
            if (!s.product_id) return false;
            const pid = s.product_id.toLowerCase();
            return restricting.every((r) =>
                lower(r.sku.compatible_product_ids).includes(pid),
            );
        });

    /**
     * Pilihan yang sedang aktif harus selalu ikut terdaftar. Tanpa ini, komponen
     * yang tidak lolos filter akan hilang dari daftar padahal sedang terpasang —
     * user tidak bisa melihat apa yang dipilih, apalagi menandainya.
     */
    const withSelected = (slotKey: string, list: T[]): T[] => {
        const current = selectedForSlot(slotKey);
        if (!current || list.some((o) => o.id === current.id)) return list;
        return [current, ...list];
    };

    const optionsForSlot = (slotKey: string): T[] => {
        const base = baseOptionsForSlot(slotKey);
        if (!enforce.value) return base;

        const restricting = restrictingSlots(slotKey, base);
        if (!restricting.length) return base;

        // Fallback: lebih baik tampilkan semua daripada layar kosong.
        const filtered = matching(base, restricting);
        return withSelected(slotKey, filtered.length ? filtered : base);
    };

    const filterHint = (slotKey: string): string | null => {
        if (!enforce.value) return null;

        const base = baseOptionsForSlot(slotKey);
        const restricting = restrictingSlots(slotKey, base);
        if (!restricting.length) return null;

        const labels = restricting.map((r) => r.slot.label).join(', ');
        return matching(base, restricting).length
            ? `Disesuaikan dengan ${labels}`
            : `Menampilkan semua (tidak ada kecocokan yang pas dengan ${labels})`;
    };

    return { enforce, baseOptionsForSlot, optionsForSlot, filterHint };
}
