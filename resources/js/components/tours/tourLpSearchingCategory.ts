import type { TourDefinition } from './index';

export const lpSearchingCategoryTour: TourDefinition = {
    id: 'lpSearchingCategory',
    title: 'LP — Telusuri Kategori',
    description: 'Mengatur section "Telusuri Kategori" di halaman depan: memilih kategori produk yang ditampilkan sebagai navigasi cepat bagi pelanggan.',
    icon: 'Search',
    routeName: 'landingpage.searching-category.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-searching-category-form"]',
            popover: {
                title: 'Konfigurasi Section Telusuri Kategori',
                description: 'Section ini menampilkan daftar kategori produk di halaman depan sebagai tombol navigasi cepat. Isi <b>judul section</b> dan <b>deskripsi</b> singkat yang ditampilkan di atas grid kategori.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-searching-category-items"]',
            popover: {
                title: 'Pilih Kategori yang Ditampilkan',
                description: 'Pilih kategori produk mana yang akan ditampilkan di section ini. Hanya kategori yang sudah memiliki <b>gambar dan status aktif</b> yang akan terlihat bagus. Atur <b>urutan tampil</b> sesuai prioritas.',
                side: 'top',
            },
        },
    ],
};
