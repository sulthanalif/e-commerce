export interface PcSlotDef {
    key: string
    label: string
    icon: string
    required: boolean
}

// Single source of truth for PC component slots — dipakai admin (Form.vue)
// dan customer (PcBuilder.vue "Rakit Sendiri"). Kategori produk di SLOT_CATEGORIES
// pernah salah (MOBO/PSU/COOLING vs nama kategori DB yang benar) dan ditemukan
// dobel di dua file berbeda — satu sumber di sini mencegah itu terulang.
export const SLOTS: PcSlotDef[] = [
    { key: 'cpu',     label: 'Processor (CPU)',     icon: '🧠', required: true  },
    { key: 'mobo',    label: 'Motherboard',          icon: '📋', required: false },
    { key: 'ram',     label: 'RAM',                  icon: '💾', required: true  },
    { key: 'ssd',     label: 'Storage (SSD/HDD)',   icon: '💿', required: true  },
    { key: 'gpu',     label: 'Graphics Card (GPU)', icon: '🖥️', required: true  },
    { key: 'psu',     label: 'Power Supply (PSU)',  icon: '⚡', required: false },
    { key: 'case',    label: 'PC Case',              icon: '📦', required: false },
    { key: 'cooling', label: 'CPU Cooler',           icon: '❄️', required: false },
]

export const SLOT_CATEGORIES: Record<string, string[]> = {
    cpu:     ['CPU'],
    gpu:     ['GPU'],
    mobo:    ['MOTHERBOARD'],
    ram:     ['RAM'],
    ssd:     ['STORAGE'],
    psu:     ['PSU & UPS'],
    case:    ['PC CASE'],
    cooling: ['KIPAS & HEATSINK'],
}
