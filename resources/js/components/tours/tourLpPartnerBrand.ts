import type { TourDefinition } from './index';

export const lpPartnerBrandTour: TourDefinition = {
    id: 'lpPartnerBrand',
    title: 'LP — Partner Brand',
    description: 'Mengelola logo brand mitra/partner yang ditampilkan di halaman depan website sebagai social proof kepercayaan.',
    icon: 'Building2',
    routeName: 'landingpage.partner-brand.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-partner-brand-table"]',
            popover: {
                title: 'Daftar Partner Brand',
                description: 'Semua logo brand mitra yang ditampilkan di section partner website. Setiap item berisi <b>nama brand, logo, link URL</b>, urutan tampil, dan status aktif.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-partner-brand-add-btn"]',
            popover: {
                title: 'Tambah Partner Brand',
                description: 'Klik untuk membuka form tambah partner brand baru. Isi <b>nama brand</b>, upload <b>logo</b> (disarankan format transparan PNG), masukkan <b>URL website</b> brand tersebut, dan atur <b>urutan tampil</b>.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-partner-brand-table"]',
            popover: {
                title: 'Edit & Hapus Partner Brand',
                description: 'Klik ikon <b>pensil</b> untuk mengedit data partner brand atau ikon <b>tong sampah</b> untuk menghapusnya. Urutan tampil dapat diubah dengan mengatur kolom <b>"Urutan"</b> pada form edit.',
                side: 'top',
            },
        },
    ],
};
