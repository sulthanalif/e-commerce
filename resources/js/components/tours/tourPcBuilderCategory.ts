import type { TourDefinition } from './index';

export const pcBuilderCategoryTour: TourDefinition = {
    id: 'pcBuilderCategory',
    title: 'Kategori Builder',
    description:
        'Bentuk rakitan PC (PC, PC Mini, PC AIO) beserta kumpulan komponen yang berlaku untuk masing-masing.',
    icon: 'PcCase',
    routeName: 'master.pc-builder-categories.index',
    category: 'katalog',
    permission: 'pc-builder-category-page',
    steps: [
        {
            element: '[data-tour="pc-builder-category-add-btn"]',
            popover: {
                title: 'Tambah Kategori Builder',
                description:
                    'Kategori builder adalah <b>bentuk rakitan</b>, bukan peruntukannya. Tiap kategori otomatis menambah satu tab <b>Rakit {nama}</b> di halaman publik <code>/pc-builder</code> dan satu langkah pilihan di tab Rekomendasi.',
                side: 'bottom',
            },
            _clickBeforeNext: '[data-tour="pc-builder-category-add-btn"]',
        },
        {
            element: '[data-tour="pc-builder-category-components"]',
            popover: {
                title: 'Komponen Kategori Ini',
                description:
                    'Tentukan <b>kategori produk mana yang jadi slot</b> saat merakit. PC AIO misalnya bisa punya MONITOR tanpa PC CASE. Klik nama kategori untuk menambah, panah <b>↑↓</b> mengatur urutan tampil, dan toggle <b>"boleh lebih dari satu"</b> mengizinkan slot itu diisi beberapa komponen berbeda (mis. SSD + HDD).',
                side: 'left',
            },
        },
        {
            element: '[data-tour="pc-builder-category-components"]',
            popover: {
                title: 'Kalau Dikosongkan',
                description:
                    'Kategori yang belum diisi komponen apa pun <b>tetap bisa dirakit</b> — ia jatuh ke 8 slot bawaan (CPU, Motherboard, RAM, Storage, GPU, PSU, Case, Cooler). Di tabel, kondisi itu ditandai <b>"8 bawaan"</b>, bukan angka nol.',
                side: 'left',
            },
        },
    ],
};
