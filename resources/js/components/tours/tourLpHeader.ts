import type { TourDefinition } from './index';

export const lpHeaderTour: TourDefinition = {
    id: 'lpHeader',
    title: 'LP — Header & Navigasi',
    description: 'Mengatur konten header website: mega-menu navigasi, banner jumbotron hero section, dan strip informasi hot sale.',
    icon: 'Globe',
    routeName: 'landingpage.header.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-header-nav"]',
            popover: {
                title: 'Menu Navigasi (Mega-menu)',
                description: 'Atur daftar menu utama di header website. Setiap item menu bisa memiliki <b>dropdown mega-menu</b> berisi sub-kategori dengan ikon FontAwesome, judul, deskripsi, dan tautan. Aktifkan toggle <b>"Sale"</b> untuk memberi badge promo pada menu tertentu.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-header-jumbotron"]',
            popover: {
                title: 'Banner Hero / Jumbotron',
                description: 'Upload <b>gambar hero section</b>, isi <b>judul utama</b> dengan teks aksen berwarna, <b>subjudul</b>, <b>deskripsi singkat</b>, dan konfigurasi dua tombol CTA (Call to Action). Tombol kedua mendukung link langsung ke WhatsApp.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-header-hotsale"]',
            popover: {
                title: 'Strip Hot Sale / Info Ticker',
                description: 'Kelola item yang tampil di <b>strip informasi di bawah header</b> (marquee/ticker). Setiap item terdiri dari <b>ikon FontAwesome, label, dan nilai</b> — misalnya: "Flash Sale", "Diskon s.d. 50%", "Free Ongkir".',
                side: 'top',
            },
        },
    ],
};
