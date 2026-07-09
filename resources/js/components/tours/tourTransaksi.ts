import type { TourDefinition } from './index';

export const transaksiTour: TourDefinition = {
    id: 'transaksi',
    title: 'Manajemen Pesanan',
    description:
        'Alur lengkap pemrosesan pesanan: dari konfirmasi pembayaran, proses packing, pengiriman Shipper, hingga penyelesaian order.',
    icon: 'ClipboardList',
    routeName: 'transactions.orders.index',
    category: 'transaksi',
    permission: 'order-page',
    steps: [
        // ── Halaman Daftar Pesanan ─────────────────────────────────────────────
        {
            element: '[data-tour="orders-search"]',
            popover: {
                title: 'Cari Pesanan',
                description:
                    'Cari berdasarkan <b>nomor order</b> atau <b>nama pelanggan</b>. Gunakan kombinasi dengan filter di bawah untuk mempersempit hasil pencarian.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="orders-filter-status"]',
            popover: {
                title: 'Filter Status & Metode',
                description:
                    'Filter pesanan berdasarkan <b>status order</b> (Pending, Reviewing, Processing, dll.), <b>metode pembayaran</b>, dan <b>status pengiriman</b> Shipper.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="orders-bulk"]',
            popover: {
                title: 'Bulk Action Pesanan',
                description:
                    'Centang beberapa pesanan via kolom checkbox kiri, lalu bar ini muncul dengan tombol aksi yang berubah sesuai status pesanan yang dipilih:<br>• <b>Reviewing</b> → <b>Konfirmasi Pembayaran</b> (tandai lunas)<br>• <b>Paid</b> → <b>Proses Pesanan</b> (mulai packing)<br>• <b>Processing</b> → <b>Request Jemput Paket</b> (dialog pilih timeslot Shipper)<br>• <b>Pending/Reviewing/Paid</b> → <b>Batalkan Pesanan</b><br>Jika pesanan yang dicentang memiliki status yang <b>berbeda-beda</b>, muncul peringatan merah — bulk action hanya bisa dilakukan pada pesanan dengan status yang sama.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="orders-table"]',
            popover: {
                title: 'Tabel Daftar Pesanan',
                description:
                    'Setiap baris menampilkan <b>nomor order, pelanggan, total bayar, metode bayar</b>, serta tiga badge status: <b>status pembayaran, status order</b>, dan <b>status pengiriman</b>. Klik ikon <b>⋯</b> di kanan baris untuk membuka aksi.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="orders-create-btn"]',
            popover: {
                title: 'Buat Pesanan Manual',
                description:
                    'Sales dapat membuat pesanan offline untuk pelanggan yang memesan via <b>telepon, WhatsApp, atau datang langsung</b>. Tekan <b>"Selanjutnya"</b> untuk membuka detail pesanan pertama.',
                side: 'left',
            },
            // Klik tombol "⋯" baris pertama → klik "Lihat Detail" di dropdown → tunggu Inertia finish
            _navigateByClick: [
                '[data-tour="orders-table"] tbody tr:first-child button',
                '[role="menuitem"]:first-of-type',
            ],
            _clickIntervalMs: 400,
        },

        // ── Halaman Detail Pesanan ─────────────────────────────────────────────
        {
            element: '[data-tour="order-detail-status"]',
            popover: {
                title: '3 Kartu Status Ringkasan',
                description:
                    'Tiga kartu berwarna menampilkan: <b>Status Order</b> (Diproses, Dikirim, dll.), <b>Status Pembayaran</b> (Lunas, Menunggu, dll.), dan <b>Status Pengiriman</b> Shipper beserta nomor AWB jika sudah ada.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="order-detail-progress"]',
            popover: {
                title: 'Progress Bar Alur Pesanan',
                description:
                    'Bar progres 6 langkah menunjukkan posisi pesanan saat ini: <b>Menunggu Bayar → Ditinjau → Dibayar → Diproses → Dikirim → Selesai</b>. Ikon dan warna berubah sesuai tahap yang sudah dilalui.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="order-detail-items"]',
            popover: {
                title: 'Item Pesanan & Rincian Total',
                description:
                    'Daftar produk yang dipesan beserta <b>nama, varian, SKU, jumlah, dan harga</b>. Di bawahnya terdapat rincian biaya: <b>subtotal, diskon voucher, ongkos kirim, biaya layanan</b>, dan <b>total bayar</b>.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="order-detail-shipping"]',
            popover: {
                title: 'Info Pengiriman & Resi',
                description:
                    'Berisi <b>nama penerima, nomor telepon, alamat tujuan, dan kurir</b>. Setelah diproses via Shipper, <b>nomor resi AWB</b> terisi otomatis. Gunakan <b>"Sync Shipper"</b> untuk update tracking atau <b>"Edit Resi"</b> untuk input manual.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="order-detail-payment-proof"]',
            popover: {
                title: 'Bukti Pembayaran / Info Midtrans',
                description:
                    'Untuk transfer <b>manual</b>: tampil foto bukti yang diupload pelanggan. Untuk <b>Midtrans</b>: tampil detail transaksi (metode, nomor VA/QR, Transaction ID) dan status konfirmasi otomatis.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="order-detail-customer"]',
            popover: {
                title: 'Informasi Pelanggan',
                description:
                    'Menampilkan <b>nama, email, nomor telepon</b> pelanggan, dan badge <b>"Guest"</b> jika memesan tanpa akun. Jika pesanan dibuat oleh sales, nama sales juga ditampilkan di sini.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="order-detail-payment-info"]',
            popover: {
                title: 'Ringkasan Pembayaran',
                description:
                    'Menampilkan <b>metode pembayaran, status, waktu konfirmasi</b>, dan <b>total tagihan</b> dalam satu kartu ringkas di sidebar kanan.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="order-detail-actions"]',
            popover: {
                title: 'Tombol Aksi — Ubah Status',
                description:
                    'Tombol berubah sesuai status pesanan saat ini:<br>• <b>Konfirmasi Pembayaran</b> (Pending/Reviewing)<br>• <b>Proses Pesanan</b> (Paid)<br>• <b>Buat Pengiriman Shipper</b> + <b>Request Penjemputan</b><br>• <b>Batalkan</b> (sebelum dikirim)<br>Ada <b>Override Manual</b> jika Shipper tidak merespons.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="order-detail-print"]',
            popover: {
                title: 'Cetak Dokumen Pesanan',
                description:
                    'Tiga dokumen siap cetak / download:<br>• <b>Invoice</b> — bukti tagihan resmi untuk pelanggan<br>• <b>Packing Slip</b> — daftar barang untuk tim gudang saat packing<br>• <b>Label Pengiriman</b> — label resi Shipper yang ditempel di paket (muncul setelah nomor AWB tersedia)',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="order-detail-history"]',
            popover: {
                title: 'Riwayat Status',
                description:
                    'Timeline kronologis setiap perubahan status: <b>status, waktu, nama admin</b> yang mengubah, dan catatan tambahan. Berguna untuk audit trail dan tracking progress internal.',
                side: 'left',
            },
        },
    ],
};
