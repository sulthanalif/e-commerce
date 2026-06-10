import type { TourDefinition } from './index';

export const lpEventsTour: TourDefinition = {
    id: 'lpEvents',
    title: 'LP — Event & Promo',
    description: 'Mengelola banner event dan halaman promo khusus: flash sale, harbolnas, new arrival, on-sale — yang tampil di halaman depan website.',
    icon: 'CalendarDays',
    routeName: 'landingpage.events.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-events-table"]',
            popover: {
                title: 'Daftar Event & Promo',
                description: 'Semua event dan banner promo yang telah dibuat. Setiap event memiliki <b>nama, tipe event</b> (Flash Sale, Harbolnas, New Arrival, On Sale), <b>periode aktif</b>, dan status tampil.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-events-add-btn"]',
            popover: {
                title: 'Buat Event Baru',
                description: 'Klik untuk membuka form pembuatan event baru. Tekan <b>"Selanjutnya"</b> untuk melanjutkan ke form.',
                side: 'left',
            },
            _navigateTo: 'landingpage.events.create',
        },
        {
            element: '[data-tour="lp-events-form-info"]',
            popover: {
                title: 'Informasi Event',
                description: 'Isi <b>nama event</b>, pilih <b>tipe event</b>, atur <b>tanggal mulai dan berakhir</b> event. Upload <b>banner event</b> yang akan tampil di halaman depan dan halaman event khusus.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-events-form-products"]',
            popover: {
                title: 'Produk dalam Event',
                description: 'Pilih produk yang termasuk dalam event ini. Produk yang ditambahkan akan tampil di halaman event khusus (misal: halaman Flash Sale). Gunakan pencarian untuk menemukan produk dengan cepat.',
                side: 'top',
            },
        },
    ],
};
