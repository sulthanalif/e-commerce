import type { TourDefinition } from './index';

export const blogTour: TourDefinition = {
    id: 'blog',
    title: 'Blog & Artikel',
    description:
        'Cara menulis artikel blog: editor konten kaya, pengaturan SEO, jadwal terbit, kategori, dan gambar utama.',
    icon: 'FileText',
    routeName: 'blogs.posts.index',
    category: 'blog',
    permission: 'blog-page',
    steps: [
        {
            element: '[data-tour="blog-table"]',
            popover: {
                title: 'Daftar Artikel Blog',
                description:
                    'Semua artikel ditampilkan beserta <b>status (Draft/Published), tanggal terbit</b>, dan kategori yang dipilih. Klik judul untuk mengedit.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="blog-add-btn"]',
            popover: {
                title: 'Tulis Artikel Baru',
                description:
                    'Tekan <b>"Selanjutnya"</b> untuk membuka halaman penulisan artikel baru dengan editor lengkap.',
                side: 'left',
            },
            _navigateTo: 'blogs.posts.create',
        },
        {
            element: '[data-tour="blog-form-title"]',
            popover: {
                title: 'Judul & Slug URL',
                description:
                    'Isi <b>judul artikel</b> — slug URL dibuat otomatis dari judul. Anda bisa mengedit slug jika ingin URL yang lebih pendek atau spesifik. Tambahkan <b>ringkasan singkat</b> untuk pratinjau di listing blog.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="blog-form-content"]',
            popover: {
                title: 'Konten Artikel',
                description:
                    'Editor teks kaya dengan dukungan lengkap: <b>heading, bold, italic, tabel, gambar, embed video YouTube</b>, dan format kode. Konten yang baik meningkatkan SEO dan engagement pembaca.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="blog-form-seo"]',
            popover: {
                title: 'Pengaturan SEO',
                description:
                    'Isi <b>meta title</b> (maks 60 karakter) dan <b>meta description</b> (maks 160 karakter). Preview Google SERP menampilkan bagaimana artikel tampil di hasil pencarian Google.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="blog-form-publish"]',
            popover: {
                title: 'Status & Jadwal Terbit',
                description:
                    'Pilih status <b>Draft</b> (belum publik) atau <b>Published</b> (langsung terbit). Atur <b>tanggal terbit</b> untuk artikel yang dijadwalkan. Aktifkan <b>"Post Unggulan"</b> agar artikel tampil di posisi prioritas.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="blog-form-sidebar"]',
            popover: {
                title: 'Kategori, Tag & Gambar Utama',
                description:
                    'Pilih <b>kategori</b> dan <b>tag</b> artikel untuk pengelompokan konten. Upload <b>gambar utama</b> (featured image) yang tampil sebagai thumbnail di listing blog dan media sosial.',
                side: 'left',
            },
        },
    ],
};
