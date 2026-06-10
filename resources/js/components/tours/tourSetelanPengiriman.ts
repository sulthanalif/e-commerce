import type { TourDefinition } from './index';

export const setelanPengirimanTour: TourDefinition = {
    id: 'setelanPengiriman',
    title: 'Setelan — Pengiriman',
    description: 'Konfigurasi integrasi Shipper API, origin area, asuransi, handling fee, dan kurir aktif per kategori layanan.',
    icon: 'Truck',
    routeName: 'admin-settings.shipping.index',
    category: 'setelan',
    permission: 'setting-shipping',
    steps: [
        {
            element: '[data-tour="setelan-shipping-api"]',
            popover: {
                title: 'Integrasi Shipper',
                description: 'Koneksi ke Shipper untuk kalkulasi ongkir real-time:<br>• <b>API Key Shipper</b> — dapatkan dari dashboard Shipper di menu API Keys. Klik <b>"Cek Koneksi"</b> setelah mengisi untuk memverifikasi<br>• <b>Origin Area ID</b> — ID area kecamatan/kelurahan lokasi gudang toko. Klik <b>"Cari Area"</b> → ketik nama kota/kecamatan → pilih dari hasil pencarian. ID ini dipakai Shipper untuk menghitung rute dan tarif pengiriman<br>• Badge <b>SANDBOX</b> muncul jika Shipper dikonfigurasi dalam mode testing',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-shipping-costs"]',
            popover: {
                title: 'Biaya & Proteksi',
                description: '• <b>Asuransi Pengiriman</b> — aktifkan agar Shipper menghitung biaya asuransi otomatis berdasarkan nilai produk yang dikirim. Biaya asuransi ditambahkan ke total ongkir di checkout<br>• <b>Handling Fee (Biaya Penanganan)</b> — nominal Rupiah yang ditambahkan ke ongkir sebagai biaya packing, bubblewrap, atau administrasi. Set ke <b>0</b> jika tidak ada biaya penanganan',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-shipping-couriers"]',
            popover: {
                title: 'Kurir Tersedia',
                description: 'Pilih layanan kurir yang aktif dan bisa dipilih pelanggan saat checkout. Kurir dikelompokkan dalam tab berdasarkan kategori: <b>Regular, Express, Same Day, Cargo, Instant</b>.<br>Gunakan <b>"Pilih Semua"</b> untuk mengaktifkan seluruh layanan di tab aktif, atau <b>"Hapus Semua"</b> untuk menonaktifkan semua. Centang tiap baris untuk memilih layanan spesifik (ditampilkan dengan logo kurir, nama layanan, dan estimasi waktu).<br><br>Klik <b>"Simpan Pengaturan"</b> di bawah form untuk menerapkan.',
                side: 'top',
            },
        },
    ],
};
