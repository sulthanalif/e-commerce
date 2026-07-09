import type { TourDefinition } from './index';

export const lpEventsTour: TourDefinition = {
    id: 'lpEvents',
    title: 'LP — Event & Promo',
    description:
        'Mengelola halaman event promosi: Flash Sale, Harbolnas, On Sale, New Arrival — lengkap dengan jadwal, banner, tema warna, dan diskon terkait.',
    icon: 'CalendarDays',
    routeName: 'landingpage.events.index',
    category: 'landingpage',
    permission: 'landingpage-event-page',
    steps: [
        {
            element: '[data-tour="lp-events-table"]',
            popover: {
                title: 'Daftar Event',
                description:
                    'Semua event yang telah dibuat. Kolom <b>Type</b> menunjukkan jenis event (Flash Sale/Harbolnas/On Sale/New Arrival), <b>Periode</b> menampilkan tanggal aktif, <b>Status</b> menandakan kondisi (Berjalan/Terjadwal/Non-aktif). Kolom <b>Homepage</b> — klik toggle untuk menjadikan event ini sebagai halaman utama (<code>/</code>) saat event berjalan.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-events-add-btn"]',
            popover: {
                title: 'Buat Event Baru',
                description:
                    'Klik tombol ini untuk membuka form pembuatan event baru. Tekan <b>"Selanjutnya"</b> untuk lanjut ke form.',
                side: 'left',
            },
            _navigateTo: 'landingpage.events.create',
        },
        {
            element: '[data-tour="lp-events-form-info"]',
            popover: {
                title: 'Informasi Event',
                description:
                    'Isi <b>Nama Event</b> (misal: "Flash Sale Juni 2025") — slug URL akan digenerate otomatis. Isi <b>Headline</b> dan <b>Subheadline</b> yang tampil di hero halaman event. Pilih <b>Type Event</b> dengan mengklik salah satu dari empat pilihan: <b>Flash Sale</b> (countdown timer), <b>Harbolnas</b> (perayaan belanja), <b>On Sale</b> (promo umum), <b>New Arrival</b> (produk baru).',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-events-form-config"]',
            popover: {
                title: 'Konfigurasi Type Event',
                description:
                    'Field tambahan yang muncul sesuai type yang dipilih. <b>Flash Sale</b>: countdown berakhir (tanggal & waktu) + badge teks. <b>Harbolnas</b>: badge tanggal (misal: "6.6") + subtitle perayaan. <b>On Sale</b>: label promo (misal: "Clearance Sale"). <b>New Arrival</b>: rentang hari produk baru (misal: 30 hari terakhir).',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-events-form-style"]',
            popover: {
                title: 'Custom Style (Opsional)',
                description:
                    'Override warna default halaman event dengan color-picker: <b>Warna Teks Header</b>, <b>Warna Background Hero</b>, <b>Warna Tombol</b>, dan <b>Warna Teks Tombol</b>. Biarkan kosong untuk menggunakan warna default tema. Berguna untuk menyesuaikan tampilan tiap event agar berbeda karakter.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-events-form-products"]',
            popover: {
                title: 'Diskon Event',
                description:
                    'Pilih <b>program diskon</b> yang sudah dibuat di menu Diskon. Produk yang ditampilkan di halaman event diambil dari SKU yang terdaftar dalam diskon tersebut. Setelah memilih, tampil ringkasan diskon: judul, periode aktif, dan jumlah SKU terdaftar. Kelola diskon di menu <b>Katalog → Diskon</b>.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-events-form-schedule"]',
            popover: {
                title: 'Jadwal & Status',
                description:
                    'Toggle <b>"Aktifkan Event"</b> untuk mengaktifkan atau menonaktifkan event ini. Atur <b>Tanggal Mulai</b> dan <b>Tanggal Berakhir</b> periode event. Event hanya berstatus <b>Berjalan</b> jika aktif DAN tanggal sekarang berada dalam rentang tersebut.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-events-form-banner"]',
            popover: {
                title: 'Tema & Banner',
                description:
                    'Atur <b>Warna Tema</b> event (dipakai untuk aksen warna di halaman) menggunakan color-picker. Upload <b>Banner Image</b> (JPG/PNG/WebP, maks. 3 MB) yang tampil sebagai gambar latar hero halaman event. Klik tombol <b>X</b> untuk mengganti gambar. Klik <b>"Buat Event"</b> setelah semua selesai diisi.',
                side: 'left',
            },
        },
    ],
};
