import type { TourDefinition } from './index';

export const kategoriTour: TourDefinition = {
    id: 'kategori',
    title: 'Kategori Produk',
    description: 'Cara mengelola kategori dan sub-kategori produk: menambah, mengedit, menonaktifkan, dan menghapus.',
    icon: 'FolderTree',
    routeName: 'master.categories.index',
    permission: 'category-page',
    steps: [
        {
            element: '[data-tour="category-table"]',
            popover: {
                title: 'Daftar Kategori',
                description: 'Semua kategori ditampilkan dalam struktur bersarang. <b>Kategori induk</b> dapat memiliki beberapa sub-kategori. Klik panah untuk memperluas atau menciutkan.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="category-add-btn"]',
            popover: {
                title: 'Tambah Kategori Baru',
                description: 'Klik tombol <b>"+ Tambah Kategori"</b> untuk membuka panel form di sisi kanan layar (sheet). Anda bisa menambah kategori induk baru atau sub-kategori.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="category-form"]',
            popover: {
                title: 'Form Kategori',
                description: 'Isi <b>ikon</b> (kelas FontAwesome, misal: fa-solid fa-laptop), <b>nama</b>, <b>deskripsi</b>, dan upload <b>gambar kategori</b>. Pilih <b>Kategori Induk</b> jika ini adalah sub-kategori.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="category-toggle-active"]',
            popover: {
                title: 'Status Aktif/Nonaktif',
                description: 'Toggle ini mengontrol apakah kategori <b>ditampilkan di toko</b>. Kategori yang dinonaktifkan tidak terlihat oleh pelanggan, namun produk di dalamnya tetap tersimpan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="category-table"]',
            popover: {
                title: 'Edit & Hapus Kategori',
                description: 'Klik ikon <b>tiga titik (⋮)</b> di kolom paling kanan setiap baris untuk membuka menu: <b>Edit Kategori</b> (perbarui data) atau <b>Hapus Kategori</b> (konfirmasi diperlukan). Kategori yang memiliki produk tidak dapat dihapus.',
                side: 'top',
            },
        },
    ],
};
