import type { TourDefinition } from './index';

export const diskonTour: TourDefinition = {
    id: 'diskon',
    title: 'Diskon & Promo Produk',
    description: 'Cara membuat, mengaktifkan, dan mengelola program diskon untuk produk atau varian SKU tertentu.',
    icon: 'Tag',
    routeName: 'discounts.index',
    category: 'katalog',
    permission: ['product-page'],
    steps: [
        {
            element: '[data-tour="discount-table"]',
            popover: {
                title: 'Daftar Program Diskon',
                description: 'Semua program diskon ditampilkan beserta <b>status aktif, periode berlaku</b>, dan jumlah SKU yang mendapatkan potongan harga.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="discount-table"]',
            popover: {
                title: 'Status & Periode Diskon',
                description: 'Kolom status menampilkan: <b>Berjalan</b> (aktif & dalam periode), <b>Terjadwal</b> (aktif tapi belum mulai), atau <b>Non-aktif</b>. Diskon hanya berlaku jika aktif DAN dalam rentang tanggal yang ditentukan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="discount-add-btn"]',
            popover: {
                title: 'Buat Program Diskon Baru',
                description: 'Tekan <b>"Selanjutnya"</b> untuk membuka halaman form pembuatan program diskon. Anda akan memilih produk dan mengatur besaran potongan per SKU.',
                side: 'left',
            },
            _navigateTo: 'discounts.create',
        },
        {
            element: '[data-tour="discount-form-info"]',
            popover: {
                title: 'Informasi Program Diskon',
                description: 'Isi <b>judul diskon</b> (misal: "Flash Sale Akhir Tahun"), <b>deskripsi</b>, dan tentukan <b>tanggal mulai</b> serta <b>tanggal berakhir</b> program promo.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="discount-form-products"]',
            popover: {
                title: 'Pilih Produk & SKU',
                description: 'Cari produk di kotak pencarian, klik untuk menambahkan ke tabel diskon. Gunakan tombol <b>"Pilih Semua"</b> untuk menambah semua hasil pencarian sekaligus.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="discount-form-sku-table"]',
            popover: {
                title: 'Atur Besaran Diskon per SKU',
                description: 'Untuk setiap SKU, pilih tipe: <b>persen (%)</b> atau <b>nominal (Rp)</b>, lalu masukkan nilai potongan. Kolom <b>"Estimasi Harga"</b> menampilkan preview harga coret secara real-time. Klik <b>"Simpan Diskon"</b> setelah selesai.',
                side: 'top',
            },
        },
    ],
};
