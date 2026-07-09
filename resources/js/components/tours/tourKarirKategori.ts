import type { TourDefinition } from './index';

export const karirKategoriTour: TourDefinition = {
    id: 'karirKategori',
    title: 'Karir — Kategori Lowongan',
    description:
        'Mengelola kategori divisi pekerjaan untuk mengelompokkan lowongan agar mudah disaring pelamar.',
    icon: 'ListChecks',
    routeName: 'careers.job-categories.index',
    category: 'karir',
    permission: 'job-category-page',
    steps: [
        {
            element: '[data-tour="job-category-table"]',
            popover: {
                title: 'Daftar Kategori Lowongan',
                description:
                    'Semua kategori divisi pekerjaan yang tersedia. Setiap lowongan wajib dipilihkan kategori, misal: <b>Teknisi, Sales, Admin, Marketing, IT Developer</b>. Pelamar dapat memfilter lowongan berdasarkan kategori ini.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="job-category-add-btn"]',
            popover: {
                title: 'Tambah Kategori Baru',
                description:
                    'Klik untuk membuka dialog tambah kategori. Tekan <b>"Selanjutnya"</b> — dialog akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="job-category-add-btn"]',
            _clickDelay: 350,
        },
        {
            element: '[data-tour="job-category-dialog-form"]',
            popover: {
                title: 'Form Kategori Lowongan',
                description:
                    'Isi <b>nama kategori</b> divisi pekerjaan. Toggle <b>Status Aktif</b> mengontrol apakah kategori ini tampil di website sebagai pilihan filter bagi pelamar. Tekan <b>"Selanjutnya"</b> — dialog akan ditutup otomatis.',
                side: 'top',
            },
            _clickBeforeNext: '[data-tour="job-category-dialog-close"]',
            _clickDelay: 350,
        },
        {
            element: '[data-tour="job-category-table"]',
            popover: {
                title: 'Edit & Hapus Kategori',
                description:
                    'Klik ikon <b>tiga titik (⋮)</b> untuk mengedit nama atau status kategori, atau menghapusnya. Pastikan tidak ada lowongan aktif yang menggunakan kategori tersebut sebelum menghapus.',
                side: 'top',
            },
        },
    ],
};
