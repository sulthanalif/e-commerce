import type { TourDefinition } from './index';

export const lpHelpSupportTour: TourDefinition = {
    id: 'lpHelpSupport',
    title: 'LP — Help & Support (FAQ)',
    description: 'Mengelola konten halaman bantuan dan FAQ: menambah pertanyaan, mengatur kategori FAQ, dan mengubah info kontak dukungan.',
    icon: 'LifeBuoy',
    routeName: 'landingpage.help-support.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-help-support-header"]',
            popover: {
                title: 'Header Halaman Help & Support',
                description: 'Isi <b>judul halaman</b> dan <b>deskripsi</b> singkat yang tampil di bagian atas halaman bantuan. Tambahkan juga <b>kata kunci pencarian</b> untuk membantu pelanggan menemukan jawaban lebih cepat.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-help-support-faq"]',
            popover: {
                title: 'Daftar FAQ',
                description: 'Kelola pertanyaan-pertanyaan yang sering ditanyakan pelanggan (FAQ). Setiap FAQ berisi <b>pertanyaan</b> dan <b>jawaban</b> lengkap. Kelompokkan FAQ berdasarkan <b>topik/kategori</b> untuk navigasi yang lebih mudah.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-help-support-contact"]',
            popover: {
                title: 'Informasi Kontak Dukungan',
                description: 'Atur <b>kanal dukungan</b> yang tersedia: nomor WhatsApp CS, email support, jam operasional, dan link ke form kontak. Info ini ditampilkan di halaman Help & Support agar pelanggan mudah menghubungi tim Anda.',
                side: 'top',
            },
        },
    ],
};
