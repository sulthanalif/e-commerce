import type { TourDefinition } from './index';

export const lpFooterTour: TourDefinition = {
    id: 'lpFooter',
    title: 'LP — Footer Website',
    description: 'Mengatur konten footer website: kolom navigasi link, info kontak, link media sosial, dan teks copyright.',
    icon: 'PanelBottom',
    routeName: 'landingpage.footer.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-footer-info"]',
            popover: {
                title: 'Informasi Toko di Footer',
                description: 'Isi <b>deskripsi singkat toko</b> yang tampil di kolom pertama footer, beserta <b>info kontak</b>: alamat fisik, nomor telepon, dan email toko.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-footer-social"]',
            popover: {
                title: 'Link Media Sosial',
                description: 'Atur ikon dan URL ke akun media sosial toko: <b>Instagram, Facebook, TikTok, YouTube, Twitter/X</b>, dll. Ikon media sosial ini tampil di footer dan beberapa bagian halaman depan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-footer-columns"]',
            popover: {
                title: 'Kolom Link Navigasi Footer',
                description: 'Tambahkan kolom-kolom link di footer (misal: "Produk", "Layanan", "Perusahaan"). Setiap kolom memiliki <b>judul kolom</b> dan daftar <b>link</b> dengan label dan URL masing-masing.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-footer-copyright"]',
            popover: {
                title: 'Teks Copyright',
                description: 'Isi <b>teks copyright</b> yang tampil di bagian paling bawah website. Contoh: "© 2025 Jaya PC. All rights reserved." Tahun dapat diisi otomatis atau diisi manual.',
                side: 'bottom',
            },
        },
    ],
};
