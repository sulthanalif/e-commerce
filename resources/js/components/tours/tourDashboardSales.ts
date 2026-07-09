import type { TourDefinition } from './index';

export const dashboardSalesTour: TourDefinition = {
    id: 'dashboardSales',
    title: 'Mengenal Dashboard Sales',
    description:
        'Pelajari cara memantau performa pribadi, status order yang kamu tangani, dan pesanan yang membutuhkan tindakan.',
    icon: 'ShoppingBag',
    routeName: 'dashboard',
    category: 'dashboard',
    permission: 'order-page',
    steps: [
        {
            element: '[data-tour="dashboard-sales-kpi"]',
            popover: {
                title: 'KPI Performa Kamu',
                description:
                    'Empat kartu ini menampilkan <b>Total Order</b> yang pernah kamu tangani, <b>Revenue Bulan Ini</b> vs bulan lalu, jumlah <b>Order Pending</b> yang menunggu bayar, dan order yang <b>Butuh Tindakan</b> konfirmasi pembayaran.',
                side: 'bottom',
                align: 'start',
            },
        },
        {
            element: '[data-tour="dashboard-sales-status"]',
            popover: {
                title: 'Status Order Kamu',
                description:
                    'Breakdown jumlah ordermu berdasarkan status: <b>Menunggu Bayar, Ditinjau, Dikonfirmasi, Diproses, Dikirim, Selesai, dan Dibatalkan</b>.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="dashboard-sales-reviewing"]',
            popover: {
                title: 'Order Perlu Konfirmasi Pembayaran',
                description:
                    'Daftar pesanan dari pelangganmu yang sudah upload bukti transfer dan menunggu verifikasi. Klik <b>"Detail"</b> untuk membuka halaman order dan melanjutkan prosesnya.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="dashboard-sales-recent"]',
            popover: {
                title: 'Order Terbaru Kamu',
                description:
                    'Sepuluh pesanan terakhir yang kamu tangani dari semua status. Klik <b>"Detail"</b> untuk melihat informasi lengkap pesanan termasuk data penerima dan pengiriman.',
                side: 'top',
            },
        },
    ],
};
