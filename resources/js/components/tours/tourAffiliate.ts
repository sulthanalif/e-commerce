import type { TourDefinition } from './index';

export const affiliateTour: TourDefinition = {
    id: 'affiliate',
    title: 'Manajemen Affiliate',
    description:
        'Kelola pendaftar program affiliate, setujui atau tangguhkan, dan pantau komisi dari setiap order yang berhasil.',
    icon: 'Users',
    routeName: 'affiliates.index',
    category: 'affiliate',
    permission: ['affiliate-page'],
    steps: [
        {
            element: '[data-tour="affiliate-list"]',
            popover: {
                title: 'Daftar Affiliate',
                description:
                    'Semua pengguna yang mendaftar sebagai affiliate tampil di sini. Status <b>Pending</b> artinya menunggu persetujuanmu.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="affiliate-filter"]',
            popover: {
                title: 'Filter Status',
                description:
                    'Filter daftar berdasarkan status: Pending, Aktif, atau Ditangguhkan.',
                side: 'bottom',
            },
        },
    ],
};

export const affiliateSettingsTour: TourDefinition = {
    id: 'affiliateSettings',
    title: 'Setelan Affiliate',
    description:
        'Konfigurasi persentase komisi, minimum penarikan, dan durasi cookie referral.',
    icon: 'Users',
    routeName: 'admin-settings.affiliate.index',
    category: 'setelan',
    permission: ['affiliate-setting'],
    steps: [
        {
            element: '[data-tour="affiliate-settings-form"]',
            popover: {
                title: 'Konfigurasi Affiliate',
                description:
                    'Atur <b>komisi (%)</b> yang diberikan ke affiliate per transaksi, <b>minimum penarikan</b> agar affiliate bisa cairkan komisi, dan <b>durasi cookie</b> (berapa hari link referral berlaku).',
                side: 'right',
            },
        },
    ],
};

export const lpAffiliateTour: TourDefinition = {
    id: 'lpAffiliate',
    title: 'Halaman Affiliate',
    description:
        'Kustomisasi konten halaman publik program affiliate: hero, keuntungan, cara daftar, cara komisi, cara WD, dan FAQ.',
    icon: 'Globe',
    routeName: 'landingpage.affiliate.index',
    category: 'landingpage',
    permission: ['affiliate-landing-page'],
    steps: [
        {
            element: '[data-tour="lp-affiliate-hero"]',
            popover: {
                title: 'Hero Section',
                description:
                    'Judul utama, subtitle, dan teks tombol CTA yang tampil di bagian atas halaman affiliate.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-affiliate-steps"]',
            popover: {
                title: 'Panduan & FAQ',
                description:
                    'Tambahkan langkah-langkah cara daftar, cara dapat komisi, cara penarikan, dan FAQ. Setiap item bisa ditambah atau dihapus.',
                side: 'right',
            },
        },
    ],
};
