import type { TourDefinition } from './index';

export const voucherTour: TourDefinition = {
    id: 'voucher',
    title: 'Voucher & Kode Promo',
    description:
        'Cara membuat, mengaktifkan, dan mengelola voucher diskon produk atau gratis ongkir yang dapat digunakan pelanggan saat checkout.',
    icon: 'Ticket',
    routeName: 'transactions.vouchers.index',
    category: 'transaksi',
    permission: 'voucher-page',
    steps: [
        {
            element: '[data-tour="voucher-table"]',
            popover: {
                title: 'Daftar Voucher',
                description:
                    'Semua voucher yang telah dibuat beserta <b>kode, tipe diskon, nilai potongan, kuota, jumlah yang sudah terpakai</b>, periode berlaku, dan status aktif.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="voucher-add-btn"]',
            popover: {
                title: 'Buat Voucher Baru',
                description:
                    'Klik tombol ini untuk membuka halaman form pembuatan voucher baru. Tekan <b>"Selanjutnya"</b> untuk melanjutkan.',
                side: 'left',
            },
            _navigateTo: 'transactions.vouchers.create',
        },
        {
            element: '[data-tour="voucher-form-basic"]',
            popover: {
                title: 'Informasi Dasar Voucher',
                description:
                    'Isi <b>kode voucher</b> (unik, yang diketik pelanggan saat checkout), <b>nama voucher</b> untuk identifikasi internal, dan pilih <b>tipe voucher</b>: <b>Diskon Produk</b> (potongan harga) atau <b>Diskon Ongkir</b> (potongan biaya pengiriman).',
                side: 'right',
            },
        },
        {
            element: '[data-tour="voucher-form-discount"]',
            popover: {
                title: 'Nilai & Batas Diskon',
                description:
                    'Pilih <b>tipe potongan</b>: <b>Persen (%)</b> atau <b>Nominal (Rp)</b>. Isi <b>nilai potongan</b>, batas maksimal diskon (untuk tipe persen), dan <b>minimum pembelian</b> agar voucher berlaku.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="voucher-form-quota"]',
            popover: {
                title: 'Kuota & Periode Voucher',
                description:
                    'Atur <b>total kuota</b> voucher (berapa kali bisa dipakai secara keseluruhan) dan <b>batas per pengguna</b> (berapa kali satu akun boleh memakai voucher ini). Atur juga <b>tanggal mulai dan berakhir</b> masa berlaku voucher.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="voucher-form-products"]',
            popover: {
                title: 'Batasi ke Produk Tertentu',
                description:
                    'Muncul saat tipe voucher adalah <b>Diskon Produk</b>. Cari dan centang produk yang boleh menggunakan voucher ini. <b>Kosongkan</b> jika voucher berlaku untuk semua produk.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="voucher-form-new-user"]',
            popover: {
                title: 'Syarat Pengguna Baru',
                description:
                    'Centang opsi ini agar voucher <b>hanya bisa digunakan oleh pelanggan yang belum pernah bertransaksi</b>. Berguna untuk voucher selamat datang atau promosi akuisisi pelanggan baru.',
                side: 'right',
            },
        },
    ],
};
