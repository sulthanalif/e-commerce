import type { TourDefinition } from './index';

export const transaksiTour: TourDefinition = {
    id: 'transaksi',
    title: 'Manajemen Pesanan',
    description: 'Alur lengkap pemrosesan pesanan: dari konfirmasi pembayaran, proses packing, pengiriman Shipper, hingga penyelesaian order.',
    icon: 'ClipboardList',
    routeName: 'transactions.orders.index',
    permission: 'order-page',
    steps: [
        {
            element: '[data-tour="orders-search"]',
            popover: {
                title: 'Cari Pesanan',
                description: 'Cari berdasarkan <b>nomor order</b> atau <b>nama pelanggan</b>. Gunakan kombinasi dengan filter di bawah untuk mempersempit hasil pencarian.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="orders-filter-status"]',
            popover: {
                title: 'Filter Status & Metode',
                description: 'Filter pesanan berdasarkan <b>status order</b> (Pending, Reviewing, Processing, dll.), <b>metode pembayaran</b>, dan <b>status pengiriman</b> Shipper.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="orders-table"]',
            popover: {
                title: 'Tabel Daftar Pesanan',
                description: 'Setiap baris menampilkan <b>nomor order, pelanggan, total bayar, metode bayar</b>, serta tiga badge status: <b>status pembayaran, status order</b>, dan <b>status pengiriman</b>.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="orders-create-btn"]',
            popover: {
                title: 'Buat Pesanan Manual',
                description: 'Sales dapat membuat pesanan offline untuk pelanggan yang memesan via <b>telepon, WhatsApp, atau datang langsung</b>. Pilih produk dan isi data pelanggan secara manual.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="order-detail-status"]',
            popover: {
                title: 'Timeline Status Pesanan',
                description: 'Progress bar 6 langkah: <b>Menunggu Bayar → Ditinjau → Dibayar → Diproses → Dikirim → Selesai</b>. Tiga blok di atas menampilkan status pembayaran dan pengiriman secara terpisah.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="order-detail-actions"]',
            popover: {
                title: 'Tombol Aksi Status',
                description: 'Tombol aksi berubah sesuai status saat ini:<br>• <b>Konfirmasi Pembayaran</b> (dari Pending/Reviewing)<br>• <b>Proses Pesanan</b> (dari Paid)<br>• <b>Buat Pengiriman Shipper</b> + <b>Request Penjemputan</b><br>• <b>Batalkan Pesanan</b> (hanya sebelum dikirim)',
                side: 'left',
            },
        },
        {
            element: '[data-tour="order-detail-shipping"]',
            popover: {
                title: 'Info Pengiriman & Resi',
                description: 'Setelah pesanan diproses via Shipper, nomor resi AWB terisi otomatis. Klik <b>"Sync Shipper"</b> untuk update tracking terbaru. Gunakan <b>"Edit Resi"</b> untuk input resi manual jika diperlukan.',
                side: 'top',
            },
        },
    ],
};
