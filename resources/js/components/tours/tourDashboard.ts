import type { TourDefinition } from './index';

export const dashboardTour: TourDefinition = {
    id: 'dashboard',
    title: 'Mengenal Dashboard Admin',
    description:
        'Pelajari cara membaca ringkasan bisnis, memantau KPI, pesanan aktif, dan performa tim sales.',
    icon: 'LayoutGrid',
    routeName: 'dashboard',
    category: 'dashboard',
    permission: 'laporan-orders',
    steps: [
        {
            element: '[data-tour="dashboard-kpi"]',
            popover: {
                title: 'Kartu KPI Utama',
                description:
                    'Empat kartu ini menampilkan <b>Pendapatan Hari Ini</b>, <b>Pendapatan Bulan Ini</b>, <b>Order Aktif</b>, dan jumlah pesanan yang membutuhkan konfirmasi pembayaran.',
                side: 'bottom',
                align: 'start',
            },
        },
        {
            element: '[data-tour="dashboard-status-summary"]',
            popover: {
                title: 'Ringkasan Status Pesanan',
                description:
                    'Lihat distribusi pesanan berdasarkan status: <b>Menunggu Bayar, Ditinjau, Diproses, Dikirim, Selesai, dan Dibatalkan</b> — semua dalam satu tampilan.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="dashboard-reviewing-orders"]',
            popover: {
                title: 'Pesanan Perlu Konfirmasi',
                description:
                    'Jika ada pesanan dengan bukti transfer manual, kartu ini akan muncul. Klik <b>"Tinjau"</b> pada baris pesanan untuk membuka detail dan mengkonfirmasi pembayaran.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="dashboard-processing-orders"]',
            popover: {
                title: 'Segera Dijemput Shipper',
                description:
                    'Pesanan berstatus <b>Diproses</b> yang menunggu penjemputan kurir. Pastikan paket sudah siap sebelum Shipper datang. AWB akan muncul otomatis setelah order dibuat di sistem Shipper.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="dashboard-shipping-orders"]',
            popover: {
                title: 'Dalam Pengiriman',
                description:
                    'Pesanan yang sedang dalam perjalanan ke pelanggan. Kolom <b>Tracking Terbaru</b> menampilkan event terakhir dari Shipper secara real-time.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="dashboard-expiring-orders"]',
            popover: {
                title: 'Pesanan Hampir Expired',
                description:
                    'Pesanan <b>Pending</b> yang mendekati batas 24 jam. Jika pelanggan tidak membayar dalam batas waktu, sistem akan membatalkan pesanan secara otomatis dan stok dikembalikan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="dashboard-revenue-chart"]',
            popover: {
                title: 'Grafik Pendapatan Tahunan',
                description:
                    'Grafik batang ini menunjukkan akumulasi pendapatan dari pesanan <b>selesai</b> per bulan sepanjang tahun berjalan. Arahkan kursor ke batang untuk melihat nominal.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="dashboard-sales-performance"]',
            popover: {
                title: 'Performa Sales Bulan Ini',
                description:
                    'Ranking tim sales berdasarkan revenue bulan berjalan. Menampilkan jumlah order yang ditangani dan total pendapatan masing-masing sales.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="dashboard-recent-orders"]',
            popover: {
                title: 'Transaksi Terbaru',
                description:
                    'Sepuluh pesanan paling baru dari semua status. Klik <b>"Detail"</b> untuk membuka halaman detail pesanan lengkap.',
                side: 'top',
            },
        },
    ],
};
