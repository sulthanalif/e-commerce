import type { TourDefinition } from './index';

export const lpGamingPcTour: TourDefinition = {
    id: 'lpGamingPc',
    title: 'LP — Banner Gaming PC',
    description: 'Mengatur konten section banner Gaming PC di halaman depan: judul, deskripsi, gambar, dan tautan ke halaman produk.',
    icon: 'Gamepad2',
    routeName: 'landingpage.gaming-pc.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-gaming-pc-form"]',
            popover: {
                title: 'Form Banner Gaming PC',
                description: 'Section ini menampilkan banner promosi Gaming PC di halaman depan. Isi <b>judul</b> section, <b>deskripsi</b> singkat, dan upload <b>gambar banner</b> yang menarik perhatian pelanggan segmen gaming.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-items"]',
            popover: {
                title: 'Item Banner & Tautan',
                description: 'Tambahkan item-item yang tampil di banner (misal: kategori produk gaming, rekomendasi build). Setiap item memiliki <b>gambar, judul, deskripsi</b>, dan <b>URL tautan</b> ke halaman produk atau kategori yang relevan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-save"]',
            popover: {
                title: 'Simpan Perubahan',
                description: 'Klik <b>"Simpan"</b> untuk menerapkan perubahan ke halaman depan website. Perubahan akan langsung terlihat oleh pengunjung.',
                side: 'bottom',
            },
        },
    ],
};
