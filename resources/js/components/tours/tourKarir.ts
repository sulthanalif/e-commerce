import type { TourDefinition } from './index';

export const karirTour: TourDefinition = {
    id: 'karir',
    title: 'Karir — Lowongan & Lamaran',
    description:
        'Cara membuat lowongan kerja, mengatur persyaratan, mengelola lamaran masuk, bulk update status, dan melihat detail pelamar beserta CV-nya.',
    icon: 'Briefcase',
    routeName: 'careers.job-postings.index',
    category: 'karir',
    permission: ['job-posting-page', 'job-application-page'],
    steps: [
        {
            element: '[data-tour="job-table"]',
            popover: {
                title: 'Daftar Lowongan Kerja',
                description:
                    'Semua posisi yang sedang atau pernah dibuka beserta <b>tipe pekerjaan, lokasi, kuota, deadline</b>, dan status tampil di website.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="job-add-btn"]',
            popover: {
                title: 'Buat Lowongan Baru',
                description:
                    'Tekan <b>"Selanjutnya"</b> untuk membuka form pembuatan lowongan kerja baru.',
                side: 'left',
            },
            _navigateTo: 'careers.job-postings.create',
        },
        {
            element: '[data-tour="job-form-basic"]',
            popover: {
                title: 'Informasi Dasar Posisi',
                description:
                    'Isi <b>judul posisi</b>, pilih <b>kategori</b>, tipe pekerjaan (<b>Full-time, Part-time, Magang, Freelance, Kontrak</b>), tipe lokasi (<b>On-site, Remote, Hybrid</b>), kota, rentang gaji, dan kuota pelamar.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="job-form-description"]',
            popover: {
                title: 'Deskripsi, Persyaratan & Benefit',
                description:
                    'Gunakan editor teks kaya untuk mengisi <b>deskripsi pekerjaan</b> (tugas dan tanggung jawab), <b>persyaratan kandidat</b> (kualifikasi, pengalaman), dan <b>benefit/keuntungan</b> yang ditawarkan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="job-form-schedule"]',
            popover: {
                title: 'Jadwal & Status Tampilan',
                description:
                    'Atur <b>tanggal terbit</b> (kapan mulai tampil di website) dan <b>deadline lamaran</b>. Toggle <b>"Tampilkan di Website"</b> untuk mengaktifkan atau menonaktifkan visibilitas lowongan. Klik <b>Selanjutnya</b> untuk melihat halaman kelola lamaran.',
                side: 'top',
            },
            _navigateTo: 'careers.job-applications.index',
        },
        {
            element: '[data-tour="application-filter"]',
            popover: {
                title: 'Filter Lamaran Masuk',
                description:
                    'Gunakan <b>kolom pencarian</b> untuk mencari pelamar berdasarkan nama atau email. Dropdown <b>Semua Posisi</b> menyaring per lowongan, dan dropdown <b>Semua Status</b> menyaring berdasarkan status: Pending (baru), Direview, Diterima, atau Ditolak.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="application-bulk"]',
            popover: {
                title: 'Bulk Update Status Lamaran',
                description:
                    'Centang beberapa baris lamaran sekaligus menggunakan kolom checkbox di kiri tabel, lalu pilih status baru dari dropdown di bar ini dan klik <b>"Terapkan"</b>. Jika status yang dipilih adalah <b>"Diterima"</b>, muncul form tambahan: <b>Tanggal & Waktu Wawancara</b>, <b>Tempat/Link meeting</b>, dan <b>Catatan</b> untuk pelamar.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="application-table"]',
            popover: {
                title: 'Lihat Detail Lamaran',
                description:
                    'Klik ikon <b>titik tiga (⋯)</b> di kolom aksi lalu pilih <b>"Lihat Detail"</b> untuk membuka halaman detail lamaran pelamar. Tekan <b>"Selanjutnya"</b> untuk melihat tampilan halaman detail.',
                side: 'top',
            },
            _navigateByClick: [
                '[data-tour="application-table"] tbody tr:first-child td:last-child button',
                '[data-slot="dropdown-menu-content"] [data-slot="dropdown-menu-item"]:first-child',
            ],
        },
        {
            element: '[data-tour="application-detail-info"]',
            popover: {
                title: 'Data Pelamar',
                description:
                    'Ringkasan identitas pelamar: <b>nama lengkap, email, nomor telepon, posisi yang dilamar</b>, dan <b>link portofolio</b> (jika ada). Di pojok kanan atas halaman tertera badge status terkini dan siapa yang terakhir mengubahnya beserta waktu perubahan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="application-detail-cv"]',
            popover: {
                title: 'Curriculum Vitae',
                description:
                    'CV yang dikirim pelamar dalam format PDF. Klik <b>"Unduh CV"</b> untuk mengunduh, atau <b>"Buka PDF di tab baru"</b> untuk membacanya langsung di browser tanpa mengunduh.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="application-detail-cover"]',
            popover: {
                title: 'Cover Letter',
                description:
                    'Surat pengantar yang dituliskan pelamar saat mendaftar — berisi motivasi, latar belakang singkat, dan alasan melamar posisi tersebut. Ditampilkan hanya jika pelamar mengisi kolom cover letter saat mengajukan lamaran.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="application-detail-status"]',
            popover: {
                title: 'Update Status Individual',
                description:
                    'Ubah status lamaran satu per satu: pilih <b>Pending, Sedang Direview, Diterima,</b> atau <b>Ditolak</b>. Jika memilih <b>"Diterima"</b>, muncul form <b>Informasi Wawancara</b> (kotak hijau): isi <b>Tanggal & Waktu</b>, <b>Tempat/Link</b> (lokasi kantor atau link Zoom), dan <b>Keterangan Tambahan</b> untuk pelamar. Klik <b>"Simpan Status"</b> untuk menerapkan perubahan.',
                side: 'left',
            },
        },
    ],
};
