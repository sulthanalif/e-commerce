import type { TourDefinition } from './index';

export const pcCompatibilityTour: TourDefinition = {
    id: 'pcCompatibility',
    title: 'Kompatibilitas PC',
    description: 'Mengatur aturan kompatibilitas antar komponen PC agar pelanggan mendapat peringatan saat memilih komponen yang tidak kompatibel.',
    icon: 'Cpu',
    routeName: 'master.pc-compatibility.index',
    category: 'katalog',
    permission: 'brand-page',
    steps: [
        {
            element: '[data-tour="pc-compatibility-table"]',
            popover: {
                title: 'Daftar Aturan Kompatibilitas',
                description: 'Semua aturan kompatibilitas yang telah didefinisikan. Setiap aturan menghubungkan dua <b>kategori produk</b> dengan atribut tertentu yang harus cocok, misalnya socket CPU dengan socket Motherboard.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-compatibility-add-btn"]',
            popover: {
                title: 'Tambah Aturan Baru',
                description: 'Klik untuk membuka form penambahan aturan kompatibilitas baru. Tekan <b>"Selanjutnya"</b> untuk melanjutkan.',
                side: 'left',
            },
            _navigateTo: 'master.pc-compatibility.create',
        },
        {
            element: '[data-tour="pc-compatibility-form"]',
            popover: {
                title: 'Form Aturan Kompatibilitas',
                description: 'Pilih <b>Kategori A</b> dan <b>Kategori B</b> yang harus divalidasi kompatibilitasnya. Tentukan <b>atribut kunci</b> yang harus cocok di antara keduanya (misal: "Socket" harus sama antara CPU dan Motherboard). Peringatan akan tampil di PC Builder saat pelanggan memilih komponen yang tidak sesuai.',
                side: 'right',
            },
        },
    ],
};
