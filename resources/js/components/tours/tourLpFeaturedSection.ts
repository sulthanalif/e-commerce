import type { TourDefinition } from './index';

export const lpFeaturedSectionTour: TourDefinition = {
    id: 'lpFeaturedSection',
    title: 'LP — Produk Unggulan',
    description: 'Mengatur section produk unggulan di halaman depan: menambah tab kategori produk unggulan dan memilih produk yang ditampilkan.',
    icon: 'Layers',
    routeName: 'landingpage.featured-section.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-featured-section-tabs"]',
            popover: {
                title: 'Tab Produk Unggulan',
                description: 'Section ini menampilkan produk dalam tab-tab tematik (misal: "Terlaris", "Baru Masuk", "Rekomendasi Gaming"). Setiap tab memiliki label dan daftar produk yang dipilih secara manual.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-featured-section-add-tab"]',
            popover: {
                title: 'Tambah Tab Baru',
                description: 'Klik tombol <b>"+ Tambah Tab"</b> untuk membuat tab unggulan baru. Isi <b>nama tab</b> yang akan tampil di halaman depan.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-featured-section-products"]',
            popover: {
                title: 'Pilih Produk per Tab',
                description: 'Untuk setiap tab, cari dan tambahkan produk yang ingin ditampilkan. Klik <b>"Tambah Produk"</b>, cari berdasarkan nama, lalu pilih produk. Atur <b>urutan tampil</b> dengan drag-and-drop atau mengubah angka urutan.',
                side: 'top',
            },
        },
    ],
};
