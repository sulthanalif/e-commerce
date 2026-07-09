import type { TourDefinition } from './index';

export const diskonTour: TourDefinition = {
    id: 'diskon',
    title: 'Diskon & Promo Produk',
    description:
        'Cara membuat, mengaktifkan, dan mengelola program diskon untuk produk atau varian SKU tertentu.',
    icon: 'Tag',
    routeName: 'discounts.index',
    category: 'katalog',
    permission: ['product-page'],
    steps: [
        {
            element: '[data-tour="discount-table"]',
            popover: {
                title: 'Daftar Program Diskon',
                description:
                    'Semua program diskon ditampilkan beserta <b>status aktif, periode berlaku</b>, dan jumlah SKU yang mendapatkan potongan harga.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="discount-table"]',
            popover: {
                title: 'Status & Periode Diskon',
                description:
                    'Kolom status menampilkan: <b>Berjalan</b> (aktif & dalam periode), <b>Terjadwal</b> (aktif tapi belum mulai), atau <b>Non-aktif</b>. Diskon hanya berlaku jika aktif DAN dalam rentang tanggal yang ditentukan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="discount-add-btn"]',
            popover: {
                title: 'Buat Program Diskon Baru',
                description:
                    'Tekan <b>"Selanjutnya"</b> untuk membuka halaman form pembuatan program diskon. Anda akan memilih produk dan mengatur besaran potongan per SKU.',
                side: 'left',
            },
            _navigateTo: 'discounts.create',
        },
        {
            element: '[data-tour="discount-form-info"]',
            popover: {
                title: 'Informasi Program Diskon',
                description:
                    'Isi <b>judul diskon</b> (misal: "Flash Sale Akhir Tahun"), <b>deskripsi</b> opsional, lalu tentukan <b>tanggal mulai</b> dan <b>tanggal berakhir</b> program promo.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="discount-form-status"]',
            popover: {
                title: 'Status & Ringkasan',
                description:
                    'Toggle <b>Status Diskon</b> untuk mengaktifkan atau menonaktifkan program ini. Diskon hanya berlaku jika <b>aktif DAN dalam rentang tanggal</b>. Kartu ini juga menampilkan jumlah produk yang sudah dipilih dan durasi program secara otomatis.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="discount-form-products"]',
            popover: {
                title: 'Pilih Produk & SKU',
                description:
                    'Ketik nama produk di kolom pencarian — dropdown SKU akan muncul otomatis. Klik SKU untuk menambahkan ke daftar, atau tekan <b>"Pilih Semua"</b> untuk menambah seluruh hasil pencarian sekaligus.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="discount-form-sku-table"]',
            popover: {
                title: 'Atur Besaran Diskon per SKU',
                description:
                    'Tiap baris SKU memiliki kolom: <b>Tipe</b> (% atau Rp), <b>Potongan</b> (masukkan nilai diskon), dan <b>Harga Akhir (Rp)</b> — kamu bisa mengisi salah satunya, keduanya akan sinkron otomatis. Kolom <b>Estimasi Harga</b> menampilkan preview harga coret real-time. Kolom <b>Maks. Qty</b> membatasi kuantitas pembelian dengan harga diskon ini (kosongkan untuk tidak dibatasi). Klik <b>"Simpan Diskon"</b> setelah selesai.',
                side: 'top',
            },
        },
    ],
};
