import type { TourDefinition } from './index';

export const lpPartnerBrandTour: TourDefinition = {
    id: 'lpPartnerBrand',
    title: 'LP — Partner Brand',
    description:
        'Mengelola jadwal tampilan brand mitra di halaman depan: memilih brand, produk yang ditampilkan, banner promosi, dan periode aktif.',
    icon: 'Building2',
    routeName: 'landingpage.partner-brand.index',
    category: 'landingpage',
    permission: 'landingpage-partner-brand-page',
    steps: [
        {
            element: '[data-tour="lp-partner-brand-table"]',
            popover: {
                title: 'Daftar Jadwal Partner Brand',
                description:
                    'Semua jadwal tampilan brand mitra yang telah dibuat. Kolom <b>Brand</b> menunjukkan brand yang dijadwalkan, <b>Banner/Judul</b> menampilkan preview, <b>Periode Tampil</b> menunjukkan rentang tanggal aktif, dan <b>Status</b> menandakan kondisi saat ini (Aktif / Belum Dimulai / Sudah Berakhir).',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-partner-brand-add-btn"]',
            popover: {
                title: 'Buat Jadwal Baru',
                description:
                    'Klik tombol ini untuk membuka form pembuatan jadwal partner brand baru. Tekan <b>"Selanjutnya"</b> untuk lanjut ke form.',
                side: 'left',
            },
            _navigateTo: 'landingpage.partner-brand.create',
        },
        {
            element: '[data-tour="lp-partner-brand-form-brand"]',
            popover: {
                title: '1. Pilih Brand',
                description:
                    'Pilih satu atau beberapa brand (untuk event kolaborasi/colab) yang ingin dijadwalkan tampil di section Partner Brand halaman depan. Setelah memilih brand, daftar produk dari brand tersebut akan muncul di kartu berikutnya.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-partner-brand-form-products"]',
            popover: {
                title: '2. Pilih Produk',
                description:
                    'Centang produk-produk dari brand yang dipilih untuk ditampilkan di grid. Klik <b>"Pilih Semua"</b> untuk memilih seluruh produk brand, atau <b>"Hapus Semua"</b> untuk mengosongkan. Produk yang tercentang akan tampil dalam preview di bawah.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-partner-brand-form-banner"]',
            popover: {
                title: '3. Banner Brand (Opsional)',
                description:
                    'Buat banner promosi di atas grid produk — semua field opsional. Isi <b>Badge Teks</b> (label kecil hijau), <b>Judul Banner</b> (teks besar), <b>Sub-judul</b>, <b>Teks & Link Tombol CTA</b>. Atur <b>Warna Gradient</b> latar banner dengan color-picker, dan upload <b>Gambar Banner</b> yang tampil di sisi kanan. Jika semua kosong, banner tidak ditampilkan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-partner-brand-form-status"]',
            popover: {
                title: 'Status & Jadwal',
                description:
                    'Toggle <b>"Aktifkan Jadwal"</b> untuk mengaktifkan atau menonaktifkan jadwal ini. Atur <b>Mulai Tampil</b> dan <b>Berakhir Pada</b> untuk menentukan periode brand ini muncul di halaman depan. Badge kondisi di bawah toggle menunjukkan status real-time (Aktif / Belum Dimulai / Sudah Berakhir). Klik <b>"Simpan Jadwal"</b> setelah selesai.',
                side: 'left',
            },
        },
    ],
};
