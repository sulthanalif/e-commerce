import type { TourDefinition } from './index';

export const produkIndexTour: TourDefinition = {
    id: 'produkIndex',
    title: 'Katalog Produk — Daftar & Pencarian',
    description:
        'Cara melihat, mencari, memfilter, dan mengekspor daftar produk. Lanjut ke tur form untuk belajar menambah produk.',
    icon: 'ShoppingBag',
    routeName: 'master.products.index',
    category: 'katalog',
    permission: 'product-page',
    steps: [
        {
            element: '[data-tour="product-table"]',
            popover: {
                title: 'Pencarian Produk',
                description:
                    'Gunakan kotak pencarian di atas tabel untuk mencari produk berdasarkan nama atau kode. Hasil difilter otomatis saat Anda mengetik.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-table"]',
            popover: {
                title: 'Tabel Produk',
                description:
                    'Menampilkan semua produk beserta <b>kode toko, kategori, stok total, jumlah varian, harga min–maks</b>, dan status aktif. Klik nama produk untuk melihat detail.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-table"]',
            popover: {
                title: 'Pilih Produk untuk Aksi Massal',
                description:
                    'Centang satu atau beberapa produk menggunakan <b>kotak centang di kolom paling kiri</b> tabel. Centang baris header untuk memilih semua produk di halaman sekaligus.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-action-bar"]',
            popover: {
                title: 'Bulk Update SKU',
                description:
                    'Setelah memilih produk, tombol <b>Update SKU</b> (oranye) akan muncul di area ini. Klik untuk membuka dialog yang memungkinkan kamu mengedit <b>harga, stok, berat, dan dimensi</b> semua varian dari produk yang dipilih — tanpa perlu buka satu per satu.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="product-import-export"]',
            popover: {
                title: 'Import & Export Data',
                description:
                    '<b>Import</b>: upload data produk massal via file Excel/CSV. <b>Export</b>: unduh seluruh data produk ke spreadsheet untuk keperluan backup atau analisis.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="product-add-btn"]',
            popover: {
                title: 'Tambah Produk Baru',
                description:
                    'Klik tombol ini untuk membuat produk baru. Pada langkah berikutnya kita akan membuka halaman form pembuatan produk lengkap.',
                side: 'left',
            },
            _navigateTo: 'master.products.create',
        },
    ],
};
