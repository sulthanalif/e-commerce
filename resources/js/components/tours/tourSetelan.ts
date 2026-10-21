import type { TourDefinition } from './index';

export const setelanTour: TourDefinition = {
    id: 'setelan',
    title: 'Setelan Toko',
    description:
        'Konfigurasi profil toko, integrasi payment gateway Midtrans, rekening bank manual, dan kurir pengiriman Shipper.',
    icon: 'Settings',
    routeName: 'admin-settings.profile.index',
    category: 'setelan',
    permission: ['setting-store', 'setting-payment', 'setting-shipping'],
    steps: [
        {
            element: '[data-tour="setelan-profil-form"]',
            popover: {
                title: 'Profil Toko',
                description:
                    'Isi <b>nama toko</b> (tampil di invoice dan label pengiriman), <b>alamat asal pengiriman</b>, <b>nomor telepon</b>, <b>email toko</b>, dan <b>nomor WhatsApp CS</b> yang tampil di halaman kontak.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-branding"]',
            popover: {
                title: 'Branding Aplikasi',
                description:
                    'Upload <b>favicon</b> (ikon kecil di tab browser) dan <b>logo utama</b> yang tampil di header toko dan email. Isi <b>nama aplikasi</b> yang tampil sebagai judul di tab browser. Klik <b>Selanjutnya</b> untuk melanjutkan ke pengaturan pembayaran.',
                side: 'right',
            },
            _navigateTo: 'admin-settings.payment.index',
        },
        {
            element: '[data-tour="setelan-bank-accounts"]',
            popover: {
                title: 'Rekening Transfer Manual',
                description:
                    'Tambahkan satu atau lebih rekening bank untuk pembayaran transfer manual. Isi <b>nama bank, nomor rekening</b>, dan <b>atas nama</b>. Semua rekening ini tampil di halaman checkout pelanggan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-ppn"]',
            popover: {
                title: 'Pajak (PPN)',
                description:
                    'Aktifkan <b>PPN</b> jika toko dikenakan pajak pertambahan nilai. Isi <b>persentase PPN</b> (umumnya 11%). Keterangan "Sudah termasuk PPN" akan tampil otomatis di halaman keranjang dan checkout pelanggan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-service-fee"]',
            popover: {
                title: 'Biaya Layanan',
                description:
                    'Isi nominal <b>Biaya Layanan</b> dalam Rupiah yang ditambahkan ke total belanja. Bisa dibatasi hanya untuk pembayaran lewat Midtrans. Set ke <b>0</b> untuk tidak mengenakan biaya layanan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-midtrans"]',
            popover: {
                title: 'Integrasi Payment Gateway (Midtrans)',
                description:
                    'Masukkan <b>Merchant ID, Server Key</b>, dan <b>Client Key</b> dari dashboard Midtrans. Pilih environment <b>Sandbox</b> (testing) atau <b>Production</b>. Klik <b>"Cek Koneksi"</b> untuk memverifikasi konfigurasi.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-payment-methods"]',
            popover: {
                title: 'Metode Pembayaran Aktif',
                description:
                    'Centang metode pembayaran yang ingin ditawarkan ke pelanggan: <b>Kartu Kredit, Virtual Account</b> (BCA/Mandiri/BNI/BRI), <b>E-Wallet</b> (GoPay/ShopeePay/QRIS), <b>Minimarket</b>, dan <b>Paylater</b>. Klik <b>Selanjutnya</b> untuk melanjutkan ke pengaturan pengiriman.',
                side: 'left',
            },
            _navigateTo: 'admin-settings.shipping.index',
        },
        {
            element: '[data-tour="setelan-shipping-api"]',
            popover: {
                title: 'Integrasi Shipper',
                description:
                    'Masukkan <b>API Key Shipper</b> dari dashboard Shipper, lalu klik <b>"Cek Koneksi"</b> untuk memverifikasi. Isi <b>Origin Area ID</b> dengan mengklik <b>"Cari Area"</b> → ketik nama kota/kecamatan toko → pilih dari hasil pencarian.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-shipping-costs"]',
            popover: {
                title: 'Biaya & Proteksi',
                description:
                    'Aktifkan <b>Asuransi Pengiriman</b> agar Shipper menghitung biaya asuransi otomatis berdasarkan nilai produk. Isi <b>Biaya Penanganan (Handling Fee)</b> dalam Rupiah — ditambahkan ke ongkir sebagai biaya packing atau admin.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-shipping-couriers"]',
            popover: {
                title: 'Kurir Tersedia',
                description:
                    'Pilih kurir aktif per tab: <b>Regular, Express, Same Day, Cargo, Instant</b>. Centang layanan yang ingin tersedia bagi pelanggan saat checkout. Gunakan <b>"Pilih Semua"</b> atau <b>"Hapus Semua"</b> untuk aksi cepat per tab.',
                side: 'top',
            },
        },
    ],
};
