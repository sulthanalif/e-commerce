import type { TourDefinition } from './index';

export const laporanTour: TourDefinition = {
    id: 'laporan',
    title: 'Laporan & Analitik Bisnis',
    description:
        'Cara membaca laporan penjualan, memfilter berdasarkan periode/sales, dan mengekspor data ke Excel.',
    icon: 'BarChart2',
    routeName: 'reports.orders',
    category: 'laporan',
    permission: [
        'laporan-orders',
        'laporan-products',
        'laporan-vouchers',
        'laporan-points',
        'laporan-sales',
        'laporan-stock',
        'laporan-applications',
        'laporan-reviews',
    ],
    steps: [
        {
            element: '[data-tour="laporan-nav"]',
            popover: {
                title: 'Menu Laporan',
                description:
                    'Tersedia <b>8 jenis laporan</b>: Pesanan, Produk Terlaris, Voucher, Poin Pelanggan, Performa Sales, Stok Produk, Lamaran Kerja, dan Ulasan Produk. Setiap laporan memiliki filter dan kolom yang relevan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="laporan-filter"]',
            popover: {
                title: 'Filter Tanggal & Parameter',
                description:
                    'Pilih <b>rentang tanggal</b> untuk menyesuaikan periode laporan. Filter tambahan tersedia: status pesanan, metode pembayaran, dan nama sales. Klik <b>"Filter"</b> untuk menerapkan.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="laporan-summary-cards"]',
            popover: {
                title: 'Kartu Ringkasan KPI',
                description:
                    'Empat kartu ringkasan menampilkan: <b>Total Pesanan, Total Revenue, Rata-rata Nilai Order</b>, dan <b>Total Dibatalkan</b> dalam periode yang dipilih. Berguna untuk laporan kilat ke manajemen.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="laporan-table"]',
            popover: {
                title: 'Data Tabel Detail',
                description:
                    'Tabel rinci per pesanan dengan semua kolom: <b>nomor order, pelanggan, status, metode bayar, kurir, subtotal, ongkir, diskon, grand total</b>, dan tanggal. Klik nomor order untuk membuka detail.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="laporan-export"]',
            popover: {
                title: 'Export Laporan',
                description:
                    'Unduh laporan sebagai <b>CSV</b> (kompatibel semua spreadsheet) atau <b>Excel</b> (format lebih rapi dengan styling). Data yang diekspor sesuai dengan filter yang aktif saat ini.',
                side: 'left',
            },
        },
    ],
};
