import type { TourDefinition } from './index';

export const lpFeaturedSectionTour: TourDefinition = {
    id: 'lpFeaturedSection',
    title: 'LP — Produk Unggulan',
    description:
        'Mengatur section produk unggulan di halaman depan: status, limit tampilan, teks judul, kategori filter tab, dan pilihan produk yang ditampilkan.',
    icon: 'Layers',
    routeName: 'landingpage.featured-section.index',
    category: 'landingpage',
    permission: 'landingpage-featured-section-page',
    steps: [
        {
            element: '[data-tour="lp-featured-section-config"]',
            popover: {
                title: 'Konfigurasi Section',
                description:
                    'Atur dua hal dasar: tombol <b>Status Tampilan</b> (Aktif/Non-Aktif) menentukan apakah section ini muncul di halaman depan, dan field <b>Limit Tampilan</b> membatasi jumlah maksimal produk yang ditampilkan di grid. Jika produk yang dipilih melebihi limit, muncul peringatan <b>OVER LIMIT</b>.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-featured-section-tabs"]',
            popover: {
                title: 'Filter Tab (Kategori)',
                description:
                    'Pilih kategori-kategori yang akan muncul sebagai <b>tombol filter tab</b> di halaman depan. Klik baris kategori untuk <b>mencentang atau menghapus centang</b> — kategori yang tercentang akan tampil sebagai tab filter. Setiap baris menampilkan nama kategori dan jumlah produk yang tersedia.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-featured-section-text"]',
            popover: {
                title: 'Konten Teks & Navigasi',
                description:
                    'Atur teks yang tampil di atas grid produk: <b>Subtitle</b> (teks kecil aksen, misal: "PENAWARAN TERBAIK") dan <b>Title</b> (judul utama section, misal: "PRODUK UNGGULAN"). Isi juga <b>Teks Tombol Bawah</b> dan <b>Link Tujuan</b> tombol "Lihat Semua" di bawah grid.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-featured-section-products"]',
            popover: {
                title: 'Pilih Produk Unggulan',
                description:
                    'Di sini tampil produk-produk dari kategori yang sudah Anda centang di Filter Tab. Gunakan kolom pencarian untuk mencari produk, lalu klik baris produk untuk <b>mencentang atau menghapus centang</b>. Produk yang tercentang akan tampil di section unggulan. Klik ikon <b>pin</b> supaya produk selalu tampil duluan, lalu atur urutannya lewat tombol <b>Atur urutan pin</b>. Klik <b>"Simpan Perubahan"</b> setelah selesai.',
                side: 'top',
            },
        },
    ],
};
