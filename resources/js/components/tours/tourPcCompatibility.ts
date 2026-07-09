import type { TourDefinition } from './index';

export const pcCompatibilityTour: TourDefinition = {
    id: 'pcCompatibility',
    title: 'Kompatibilitas PC',
    description:
        'Menandai produk mana saja yang cocok satu sama lain agar pelanggan mendapat peringatan saat memilih komponen yang tidak kompatibel.',
    icon: 'Cpu',
    routeName: 'master.pc-compatibility.index',
    category: 'katalog',
    permission: 'brand-page',
    steps: [
        {
            element: '[data-tour="pc-compatibility-search"]',
            popover: {
                title: 'Cari Produk',
                description:
                    'Cari dan pilih produk yang ingin diatur kompatibilitasnya, misalnya sebuah Motherboard.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-compatibility-configured"]',
            popover: {
                title: 'Produk yang Sudah Diatur',
                description:
                    'Daftar produk yang sudah punya pasangan kompatibilitas. Klik salah satu untuk langsung membuka dan mengubah pengaturannya.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-compatibility-manage"]',
            popover: {
                title: 'Produk Terpilih',
                description:
                    'Setelah produk dipilih, semua produk yang sudah ditandai kompatibel dengannya akan tampil di sini.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-compatibility-add"]',
            popover: {
                title: 'Tambah Produk Kompatibel',
                description:
                    'Pilih <b>kategori produk lain</b> (misal: CPU), lalu pilih satu atau beberapa produk dari kategori tersebut yang cocok dengan produk terpilih. Klik <b>Tambah</b> untuk menyimpan.',
                side: 'right',
            },
        },
    ],
};
