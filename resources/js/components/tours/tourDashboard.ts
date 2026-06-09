import type { TourDefinition } from './index';

export const dashboardTour: TourDefinition = {
    id: 'dashboard',
    title: 'Mengenal Dashboard',
    description: 'Pelajari cara membaca ringkasan bisnis, memantau KPI, dan mengakses pesanan aktif dengan cepat.',
    icon: 'LayoutGrid',
    routeName: 'dashboard',
    permission: 'dashboard',
    steps: [
        {
            element: '[data-tour="dashboard-kpi"]',
            popover: {
                title: 'Kartu KPI Utama',
                description: 'Empat kartu ini menampilkan <b>Pendapatan Hari Ini</b>, <b>Pendapatan Bulan Ini</b>, <b>Order Aktif</b>, dan jumlah pesanan yang membutuhkan konfirmasi pembayaran.',
                side: 'bottom',
                align: 'start',
            },
        },
        {
            element: '[data-tour="dashboard-status-summary"]',
            popover: {
                title: 'Ringkasan Status Pesanan',
                description: 'Lihat distribusi pesanan berdasarkan status: <b>Menunggu Bayar, Ditinjau, Diproses, Dikirim, Selesai, dan Dibatalkan</b> — semua dalam satu tampilan.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="dashboard-reviewing-orders"]',
            popover: {
                title: 'Pesanan Perlu Konfirmasi',
                description: 'Daftar pesanan dengan bukti transfer manual yang menunggu verifikasi admin. Klik <b>"Tinjau"</b> untuk membuka detail dan mengkonfirmasi pembayaran.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="dashboard-revenue-chart"]',
            popover: {
                title: 'Grafik Pendapatan Tahunan',
                description: 'Grafik batang ini menunjukkan akumulasi pendapatan dari pesanan <b>selesai</b> per bulan sepanjang tahun berjalan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="dashboard-recent-orders"]',
            popover: {
                title: 'Transaksi Terbaru',
                description: 'Sepuluh pesanan paling baru dari semua status. Klik <b>"Detail"</b> untuk membuka halaman detail pesanan lengkap.',
                side: 'top',
            },
        },
    ],
};
