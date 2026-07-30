import type { TourDefinition } from './index';

export const pcCompatibilityTour: TourDefinition = {
    id: 'pcCompatibility',
    title: 'Kompatibilitas PC',
    description:
        'Menandai produk mana saja yang cocok satu sama lain, per kategori builder, agar pelanggan tidak memilih komponen yang tidak kompatibel.',
    icon: 'Cpu',
    routeName: 'master.pc-compatibility.index',
    category: 'katalog',
    permission: 'pc-compatibility-page',
    steps: [
        {
            element: '[data-tour="pc-compatibility-table"]',
            popover: {
                title: 'Produk yang Sudah Diatur',
                description:
                    'Daftar produk yang sudah punya pasangan kompatibilitas. Satu produk bisa muncul <b>lebih dari sekali</b> — sekali untuk tiap kategori builder, karena pasangannya boleh berbeda. Klik salah satu untuk mengubahnya.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-compatibility-add-btn"]',
            popover: {
                title: 'Atur Kompatibilitas Baru',
                description:
                    'Klik untuk membuka form pengaturan pasangan komponen yang baru.',
                side: 'bottom',
            },
            _clickBeforeNext: '[data-tour="pc-compatibility-add-btn"]',
            _navigateTo: 'master.pc-compatibility.create',
        },
        {
            element: '[data-tour="pc-compatibility-builder-category"]',
            popover: {
                title: 'Pilih Kategori Builder Dulu',
                description:
                    'Aturan kompatibilitas <b>selalu milik satu kategori builder</b> — motherboard yang sama bisa cocok dengan casing ATX di "PC" tapi casing SFF di "PC Mini". Karena itu ini wajib dipilih lebih dulu, dan mengubahnya akan <b>memuat ulang daftar komponen</b> mengikuti kategori tersebut.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-compatibility-anchor-picker"]',
            popover: {
                title: 'Produk Acuan',
                description:
                    'Pilih satu produk sebagai acuan, misalnya sebuah Motherboard. Semua pasangan yang kamu tandai berikutnya dihitung kompatibel dengan produk ini.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-compatibility-slots"]',
            popover: {
                title: 'Tandai Komponen yang Cocok',
                description:
                    'Slot yang tampil di sini <b>mengikuti komponen kategori builder terpilih</b>, bukan daftar tetap — kalau di <b>Katalog → Kategori Builder</b> sebuah kategori tidak punya slot casing, slot itu tidak muncul di sini. Tandai produk yang cocok di tiap slot, lalu simpan.',
                side: 'top',
            },
        },
    ],
};
