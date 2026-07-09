import type { TourDefinition } from './index';

export const lpSearchingCategoryTour: TourDefinition = {
    id: 'lpSearchingCategory',
    title: 'LP — Telusuri Kategori',
    description:
        'Mengatur section "Telusuri Kategori" di halaman depan: status tampil, judul, serta memilih kategori dan brand yang ditampilkan kepada pengunjung.',
    icon: 'Search',
    routeName: 'landingpage.searching-category.index',
    category: 'landingpage',
    permission: 'landingpage-searching-category-page',
    steps: [
        {
            element: '[data-tour="lp-searching-category-form"]',
            popover: {
                title: 'Konfigurasi Umum',
                description:
                    'Atur dua pengaturan dasar section ini: tombol <b>Status Section</b> (Aktif/Non-Aktif) menentukan apakah section ini muncul di halaman depan, dan field <b>Maks. Tampilan</b> membatasi berapa banyak kategori yang ditampilkan (rekomendasi: 16).',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-searching-category-items"]',
            popover: {
                title: 'Konten Teks & Navigasi',
                description:
                    'Isi teks yang tampil di atas grid kategori: <b>Subtitle</b> (teks kecil, misal: "Jelajahi Produk") dan <b>Title</b> (judul besar, misal: "Kategori Utama"). Atur juga <b>Label Tombol</b> dan <b>Link Tombol</b> "Lihat Semua" yang mengarah ke halaman shop.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-searching-category-categories"]',
            popover: {
                title: 'Pilih Kategori yang Tampil',
                description:
                    'Pilih mode tampil kategori: <b>Otomatis</b> — semua kategori aktif ditampilkan secara otomatis. <b>Manual</b> — pilih sendiri menggunakan toggle per grup kategori; expand grup untuk centang/uncentang sub-kategori secara individual. Sub-kategori yang di-uncentang akan disembunyikan dengan badge "Sembunyikan".',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-searching-category-brands"]',
            popover: {
                title: 'Pilih Brand yang Tampil',
                description:
                    'Sama seperti kategori, ada dua mode: <b>Otomatis</b> — semua brand aktif ditampilkan. <b>Manual</b> — centang atau uncentang brand satu per satu. Klik <b>"Semua"</b> untuk memilih ulang semua, atau <b>"Kosongkan"</b> untuk menyembunyikan semua brand. Klik <b>"Simpan Perubahan"</b> setelah selesai.',
                side: 'right',
            },
        },
    ],
};
