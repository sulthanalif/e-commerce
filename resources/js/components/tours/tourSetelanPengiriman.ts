import type { TourDefinition } from './index';

export const setelanPengirimanTour: TourDefinition = {
    id: 'setelanPengiriman',
    title: 'Setelan — Pengiriman',
    description:
        'Konfigurasi integrasi Shipper API, origin area, asuransi, handling fee, kurir aktif, dan pengiriman internal oleh toko sendiri.',
    icon: 'Truck',
    routeName: 'admin-settings.shipping.index',
    category: 'setelan',
    permission: 'setting-shipping',
    steps: [
        {
            element: '[data-tour="setelan-shipping-api"]',
            popover: {
                title: 'Integrasi Shipper',
                description:
                    'Koneksi ke Shipper untuk kalkulasi ongkir real-time:<br>• <b>API Key Shipper</b> — dapatkan dari dashboard Shipper di menu API Keys. Klik <b>"Cek Koneksi"</b> setelah mengisi untuk memverifikasi<br>• <b>Origin Area ID</b> — ID area kecamatan/kelurahan lokasi gudang toko. Klik <b>"Cari Area"</b> → ketik nama kota/kecamatan → pilih dari hasil pencarian. ID ini dipakai Shipper untuk menghitung rute dan tarif pengiriman<br>• Badge <b>SANDBOX</b> muncul jika Shipper dikonfigurasi dalam mode testing',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-shipping-costs"]',
            popover: {
                title: 'Biaya & Proteksi',
                description:
                    '• <b>Asuransi Pengiriman</b> — aktifkan agar Shipper menghitung biaya asuransi otomatis berdasarkan nilai produk yang dikirim. Biaya asuransi ditambahkan ke total ongkir di checkout<br>• <b>Handling Fee (Biaya Penanganan)</b> — nominal Rupiah yang ditambahkan ke ongkir sebagai biaya packing, bubblewrap, atau administrasi. Set ke <b>0</b> jika tidak ada biaya penanganan',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-shipping-couriers"]',
            popover: {
                title: 'Kurir Tersedia (Shipper)',
                description:
                    'Pilih layanan kurir pihak ketiga yang aktif via Shipper. Dikelompokkan dalam tab: <b>Regular, Express, Same Day, Cargo, Instant</b>.<br>Gunakan <b>"Pilih Semua"</b> untuk mengaktifkan seluruh layanan di tab aktif, atau <b>"Hapus Semua"</b> untuk menonaktifkan semua. Centang tiap baris untuk memilih layanan spesifik (ditampilkan dengan logo kurir, nama layanan, dan estimasi waktu).',
                side: 'top',
            },
        },
        {
            element: '[data-tour="setelan-shipping-internal"]',
            popover: {
                title: 'Pengiriman Internal (Antar Toko)',
                description:
                    'Opsi pengiriman yang dilakukan langsung oleh toko tanpa kurir pihak ketiga. Saat diaktifkan, pilihan ini muncul di checkout dan form pesanan manual.<br><br>• <b>Toggle Aktifkan</b> — hidupkan/matikan opsi ini di halaman checkout<br>• <b>Nama Layanan</b> — nama yang tampil ke pelanggan, contoh: <i>Antar Toko</i><br>• <b>Ongkos Kirim</b> — biaya pengiriman (isi 0 untuk gratis)<br>• <b>Minimal Pembelian</b> — opsi ini hanya muncul di checkout jika total produk pelanggan mencapai nominal ini (isi 0 untuk tidak ada batas)<br>• <b>Estimasi Pengiriman</b> — contoh: <i>1-2 hari kerja</i><br>• <b>Deskripsi</b> — catatan tambahan (opsional)<br><br><b>Cakupan Area:</b><br>• <b>Seluruh Indonesia</b> — muncul untuk semua tujuan<br>• <b>Jabodetabek</b> — hanya muncul jika kota tujuan mengandung kata Jakarta, Bogor, Depok, Tangerang, atau Bekasi<br>• <b>Pilih Kota Manual</b> — ketik nama kota di kolom pencarian → klik untuk menambahkan ke daftar. Order ke kota yang tidak ada di daftar tidak akan melihat opsi ini<br><br>Klik <b>"Simpan Pengaturan"</b> di bawah untuk menerapkan.',
                side: 'top',
            },
        },
    ],
};
