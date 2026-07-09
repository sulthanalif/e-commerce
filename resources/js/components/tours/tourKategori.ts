import type { TourDefinition } from './index';

export const kategoriTour: TourDefinition = {
    id: 'kategori',
    title: 'Kategori Produk',
    description:
        'Cara mengelola kategori dan sub-kategori produk: menambah, mengisi form, mengatur status aktif, dan mengedit/menghapus.',
    icon: 'FolderTree',
    routeName: 'master.categories.index',
    category: 'katalog',
    permission: 'category-page',
    steps: [
        {
            element: '[data-tour="category-table"]',
            popover: {
                title: 'Daftar Kategori',
                description:
                    'Semua kategori ditampilkan dalam tabel. <b>Kategori induk</b> dapat memiliki beberapa sub-kategori. Kolom <b>Status</b> menunjukkan apakah kategori aktif di toko.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="category-add-btn"]',
            popover: {
                title: 'Tambah Kategori Baru',
                description:
                    'Klik tombol ini untuk membuka panel form di sisi kanan layar. Tekan <b>"Selanjutnya"</b> — panel akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="category-add-btn"]',
            _clickDelay: 450,
        },
        {
            element: '[data-tour="category-form-body"]',
            popover: {
                title: 'Form Isian Kategori',
                description:
                    'Isi semua kolom yang tersedia: <b>ikon FontAwesome</b> (misal: fa-solid fa-laptop) — preview langsung muncul di sebelah kiri input, <b>nama kategori</b>, <b>deskripsi</b>, dan pilih <b>Kategori Induk</b> jika ini sub-kategori.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="category-toggle-active"]',
            _scrollIntoView: true,
            popover: {
                title: 'Status Aktif / Nonaktif',
                description:
                    'Toggle ini mengontrol apakah kategori <b>ditampilkan di toko</b>. Kategori yang dinonaktifkan tidak terlihat pelanggan, namun produk di dalamnya tetap tersimpan. Tekan <b>"Selanjutnya"</b> — panel akan ditutup otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="category-sheet-close"]',
            _clickDelay: 400,
        },
        {
            element: '[data-tour="category-table"]',
            popover: {
                title: 'Edit & Hapus Kategori',
                description:
                    'Klik ikon <b>tiga titik (⋮)</b> di kolom paling kanan setiap baris untuk membuka menu: <b>Edit Kategori</b> (perbarui data) atau <b>Hapus Kategori</b> (konfirmasi diperlukan). Kategori yang masih memiliki produk tidak dapat dihapus.',
                side: 'top',
            },
        },
    ],
};
