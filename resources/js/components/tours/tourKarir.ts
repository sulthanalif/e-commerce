import type { TourDefinition } from './index';

export const karirTour: TourDefinition = {
    id: 'karir',
    title: 'Karir — Lowongan & Lamaran',
    description: 'Cara membuat lowongan kerja, mengatur persyaratan, dan mengelola lamaran masuk termasuk update status bulk.',
    icon: 'Briefcase',
    routeName: 'careers.job-postings.index',
    category: 'karir',
    permission: ['job-posting-page', 'job-application-page'],
    steps: [
        {
            element: '[data-tour="job-table"]',
            popover: {
                title: 'Daftar Lowongan Kerja',
                description: 'Semua posisi yang sedang atau pernah dibuka beserta <b>tipe pekerjaan, lokasi, kuota, deadline</b>, dan status tampil di website.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="job-add-btn"]',
            popover: {
                title: 'Buat Lowongan Baru',
                description: 'Tekan <b>"Selanjutnya"</b> untuk membuka form pembuatan lowongan kerja baru.',
                side: 'left',
            },
            _navigateTo: 'careers.job-postings.create',
        },
        {
            element: '[data-tour="job-form-basic"]',
            popover: {
                title: 'Informasi Dasar Posisi',
                description: 'Isi <b>judul posisi</b>, pilih <b>kategori</b>, tipe pekerjaan (<b>Full-time, Part-time, Magang, Freelance, Kontrak</b>), tipe lokasi (<b>On-site, Remote, Hybrid</b>), kota, rentang gaji, dan kuota pelamar.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="job-form-description"]',
            popover: {
                title: 'Deskripsi, Persyaratan & Benefit',
                description: 'Gunakan editor teks kaya untuk mengisi <b>deskripsi pekerjaan</b> (tugas dan tanggung jawab), <b>persyaratan kandidat</b> (kualifikasi, pengalaman), dan <b>benefit/keuntungan</b> yang ditawarkan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="job-form-schedule"]',
            popover: {
                title: 'Jadwal & Status Tampilan',
                description: 'Atur <b>tanggal terbit</b> (kapan mulai tampil di website) dan <b>deadline lamaran</b>. Toggle <b>"Tampilkan di Website"</b> untuk mengaktifkan atau menonaktifkan visibilitas lowongan. Klik <b>Selanjutnya</b> untuk melihat halaman kelola lamaran.',
                side: 'top',
            },
            _navigateTo: 'careers.job-applications.index',
        },
        {
            element: '[data-tour="application-filter"]',
            popover: {
                title: 'Filter Lamaran Masuk',
                description: 'Saring lamaran berdasarkan <b>posisi</b> dan <b>status</b>: Pending (baru masuk), Direview, Diterima, atau Ditolak. Gunakan pencarian untuk menemukan pelamar berdasarkan nama atau email.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="application-bulk"]',
            popover: {
                title: 'Bulk Update Status Lamaran',
                description: 'Centang beberapa lamaran sekaligus → pilih status baru dari dropdown. Jika status <b>"Diterima"</b>, isi otomatis form tambahan: tanggal & waktu wawancara, lokasi/link meeting, dan catatan tambahan untuk pelamar.',
                side: 'top',
            },
        },
    ],
};
