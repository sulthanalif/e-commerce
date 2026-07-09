import type { TourDefinition } from './index';

export const setelanProfilTour: TourDefinition = {
    id: 'setelanProfil',
    title: 'Setelan — Profil & Tampilan Toko',
    description:
        'Konfigurasi identitas toko (nama, alamat, kontak) dan branding aplikasi (nama, favicon, logo).',
    icon: 'Store',
    routeName: 'admin-settings.profile.index',
    category: 'setelan',
    permission: 'setting-store',
    steps: [
        {
            element: '[data-tour="setelan-profil-form"]',
            popover: {
                title: 'Informasi Dasar Toko',
                description:
                    'Isi identitas toko yang digunakan di berbagai tempat:<br>• <b>Nama Toko</b> — tampil di invoice dan label pengiriman yang dicetak<br>• <b>Alamat Toko</b> — digunakan sebagai titik asal pickup oleh Shipper<br>• <b>Nomor Telepon</b> & <b>Email Toko</b> — tampil di dokumen resmi dan halaman kontak<br>• <b>Nomor WhatsApp CS</b> — format internasional tanpa + (misal: 6281xxx), digunakan pada tombol melayang WhatsApp di website publik',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-branding"]',
            popover: {
                title: 'Tampilan & Branding Aplikasi',
                description:
                    '• <b>Nama Aplikasi</b> — teks yang muncul di judul tab browser (misal: "Jaya PC App")<br>• <b>Icon Aplikasi (Favicon)</b> — gambar kecil di tab browser. Disarankan PNG/ICO ukuran 512×512 px<br>• <b>Logo Aplikasi</b> — gambar yang tampil di sidebar panel admin dan halaman login. Gunakan format PNG dengan latar transparan untuk hasil terbaik<br><br>Klik <b>"Simpan Perubahan"</b> di bawah form untuk menerapkan semua perubahan sekaligus.',
                side: 'right',
            },
        },
    ],
};
