import type { TourDefinition } from './index';

export const setelanTour: TourDefinition = {
    id: 'setelan',
    title: 'Setelan Toko',
    description: 'Konfigurasi profil toko, integrasi payment gateway Midtrans, rekening bank manual, dan kurir pengiriman Shipper.',
    icon: 'Settings',
    routeName: 'admin-settings.profile.index',
    permission: ['setting-store', 'setting-payment', 'setting-shipping'],
    steps: [
        {
            element: '[data-tour="setelan-profil-form"]',
            popover: {
                title: 'Profil Toko',
                description: 'Isi <b>nama toko</b> (tampil di invoice dan label pengiriman), <b>alamat asal pengiriman</b>, <b>nomor telepon</b>, <b>email toko</b>, dan <b>nomor WhatsApp CS</b> yang tampil di halaman kontak.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-branding"]',
            popover: {
                title: 'Branding Aplikasi',
                description: 'Upload <b>favicon</b> (ikon kecil di tab browser) dan <b>logo utama</b> yang tampil di header toko dan email. Isi <b>nama aplikasi</b> yang tampil sebagai judul di tab browser.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-bank-accounts"]',
            popover: {
                title: 'Rekening Transfer Manual',
                description: 'Tambahkan satu atau lebih rekening bank untuk pembayaran transfer manual. Isi <b>nama bank, nomor rekening</b>, dan <b>atas nama</b>. Semua rekening ini tampil di halaman checkout pelanggan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-midtrans"]',
            popover: {
                title: 'Integrasi Payment Gateway (Midtrans)',
                description: 'Masukkan <b>Merchant ID, Server Key</b>, dan <b>Client Key</b> dari dashboard Midtrans. Pilih environment <b>Sandbox</b> (testing) atau <b>Production</b>. Klik <b>"Cek Koneksi"</b> untuk memverifikasi konfigurasi.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-payment-methods"]',
            popover: {
                title: 'Metode Pembayaran Aktif',
                description: 'Centang metode pembayaran yang ingin ditawarkan ke pelanggan: <b>Kartu Kredit, Virtual Account</b> (BCA/Mandiri/BNI/BRI), <b>E-Wallet</b> (GoPay/ShopeePay/QRIS), <b>Minimarket</b>, dan <b>Paylater</b>.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="setelan-shipping-couriers"]',
            popover: {
                title: 'Kurir Pengiriman (Shipper)',
                description: 'Di halaman Pengiriman: masukkan <b>API Key Shipper</b>, set <b>area asal</b>, dan pilih kurir aktif per tab: <b>Regular, Express, Same Day, Cargo, Instant</b>. Centang kurir yang ingin tersedia bagi pelanggan saat checkout.',
                side: 'right',
            },
        },
    ],
};
