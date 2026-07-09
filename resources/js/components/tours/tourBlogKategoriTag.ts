import type { TourDefinition } from './index';

export const blogKategoriTagTour: TourDefinition = {
    id: 'blogKategoriTag',
    title: 'Blog — Kategori & Tag',
    description:
        'Mengelola kategori dan tag artikel blog. Kategori mengelompokkan artikel per topik, tag lebih granular dan bisa lebih dari satu per artikel.',
    icon: 'FolderOpen',
    routeName: 'blogs.categories.index',
    category: 'blog',
    permission: 'blog-page',
    steps: [
        {
            element: '[data-tour="blog-category-table"]',
            popover: {
                title: 'Daftar Kategori Blog',
                description:
                    'Semua kategori artikel. Setiap artikel harus memiliki satu kategori (misal: <b>Tips PC, Review Produk, Berita Tech</b>). Pelanggan dapat menyaring artikel berdasarkan kategori di halaman blog.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="blog-category-add-btn"]',
            popover: {
                title: 'Tambah Kategori Blog',
                description:
                    'Klik untuk membuka dialog tambah kategori. Tekan <b>"Selanjutnya"</b> — dialog akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="blog-category-add-btn"]',
            _clickDelay: 350,
        },
        {
            element: '[data-tour="blog-category-dialog-form"]',
            popover: {
                title: 'Form Kategori Blog',
                description:
                    'Isi <b>nama kategori</b> — slug URL dibuat otomatis dari nama (bisa diisi manual jika ingin URL khusus). Tambahkan <b>deskripsi</b> singkat dan atur <b>urutan tampil</b>. Tekan <b>"Selanjutnya"</b> — dialog akan ditutup otomatis.',
                side: 'top',
            },
            _clickBeforeNext: '[data-tour="blog-category-dialog-close"]',
            _clickDelay: 350,
        },
        {
            element: '[data-tour="blog-category-table"]',
            popover: {
                title: 'Edit & Hapus Kategori',
                description:
                    'Klik ikon <b>tiga titik (⋮)</b> di setiap baris untuk Edit atau Hapus kategori. Kategori yang masih digunakan artikel tidak dapat dihapus. Tekan <b>"Selanjutnya"</b> untuk melihat manajemen Tag.',
                side: 'top',
            },
            _navigateTo: 'blogs.tags.index',
        },
        {
            element: '[data-tour="blog-tag-table"]',
            popover: {
                title: 'Daftar Tag Blog',
                description:
                    'Semua tag yang tersedia. Tag lebih fleksibel dari kategori — satu artikel bisa memiliki <b>banyak tag</b>. Tag membantu pengelompokan konten secara granular dan meningkatkan SEO internal.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="blog-tag-add-btn"]',
            popover: {
                title: 'Tambah Tag Baru',
                description:
                    'Klik untuk membuka dialog tambah tag. Tekan <b>"Selanjutnya"</b> — dialog akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="blog-tag-add-btn"]',
            _clickDelay: 350,
        },
        {
            element: '[data-tour="blog-tag-dialog-form"]',
            popover: {
                title: 'Form Tag Blog',
                description:
                    'Isi <b>nama tag</b> (misal: "Gaming PC", "Budget Build", "RTX 4090") — slug dibuat otomatis. Atur <b>urutan tampil</b>. Tag juga dapat langsung dibuat saat menulis artikel di form Post. Tekan <b>"Selanjutnya"</b> — dialog akan ditutup.',
                side: 'top',
            },
            _clickBeforeNext: '[data-tour="blog-tag-dialog-close"]',
            _clickDelay: 350,
        },
        {
            element: '[data-tour="blog-tag-table"]',
            popover: {
                title: 'Edit & Hapus Tag',
                description:
                    'Klik ikon <b>tiga titik (⋮)</b> untuk mengedit atau menghapus tag. Tag yang sedang digunakan oleh artikel tidak dapat dihapus sebelum artikel tersebut diubah terlebih dahulu.',
                side: 'top',
            },
        },
    ],
};
