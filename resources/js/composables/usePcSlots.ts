export interface PcSlotDef {
    key: string;
    label: string;
    /** Label ringkas untuk ruang sempit (kartu, tabel) — `label` memotong nama produk. */
    short: string;
    icon: string;
    required: boolean;
    /** Boleh diisi beberapa komponen berbeda sekaligus (mis. SSD + HDD). */
    multi?: boolean;
}

// Single source of truth for PC component slots — dipakai admin (Form.vue)
// dan customer (PcBuilder.vue "Rakit Sendiri"). Kategori produk di SLOT_CATEGORIES
// pernah salah (MOBO/PSU/COOLING vs nama kategori DB yang benar) dan ditemukan
// dobel di dua file berbeda — satu sumber di sini mencegah itu terulang.
// GPU tidak wajib: build office/server sering mengandalkan grafis onboard CPU.
// RAM & Storage bertanda `multi` — boleh diisi beberapa komponen berbeda.
export const SLOTS: PcSlotDef[] = [
    { key: 'cpu', label: 'Processor (CPU)', short: 'CPU', icon: '🧠', required: true },
    { key: 'mobo', label: 'Motherboard', short: 'Mobo', icon: '📋', required: false },
    { key: 'ram', label: 'RAM', short: 'RAM', icon: '💾', required: true, multi: true },
    { key: 'ssd', label: 'Storage (SSD/HDD)', short: 'Storage', icon: '💿', required: true, multi: true },
    { key: 'gpu', label: 'Graphics Card (GPU)', short: 'GPU', icon: '🖥️', required: false },
    { key: 'psu', label: 'Power Supply (PSU)', short: 'PSU', icon: '⚡', required: false },
    { key: 'case', label: 'PC Case', short: 'Case', icon: '📦', required: false },
    { key: 'cooling', label: 'CPU Cooler', short: 'Cooler', icon: '❄️', required: false },
];

export const isMultiSlot = (key: string) =>
    SLOTS.some((s) => s.key === key && s.multi);

export const SLOT_CATEGORIES: Record<string, string[]> = {
    cpu: ['CPU'],
    gpu: ['GPU'],
    mobo: ['MOTHERBOARD'],
    ram: ['RAM'],
    ssd: ['STORAGE'],
    psu: ['PSU & UPS'],
    case: ['PC CASE'],
    cooling: ['KIPAS & HEATSINK'],
};
