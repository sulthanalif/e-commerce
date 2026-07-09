import type { TourDefinition } from './index';

export const lpWhyChooseUsTour: TourDefinition = {
    id: 'lpWhyChooseUs',
    title: 'LP — Keunggulan Kami',
    description:
        'Mengatur section "Keunggulan Kami" / Why Choose Us: judul, daftar fitur keunggulan dengan ikon, dan blok konsultasi CTA.',
    icon: 'ThumbsUp',
    routeName: 'landingpage.why-choose-us.index',
    category: 'landingpage',
    permission: 'landingpage-why-choose-us-page',
    steps: [
        {
            element: '[data-tour="lp-why-choose-us-header"]',
            popover: {
                title: 'Judul & Deskripsi Section',
                description:
                    'Isi <b>Subtitle</b> (misal: "KEUNGGULAN KAMI"), <b>Title (Judul Besar)</b>, dan <b>Deskripsi Paragraf</b> singkat yang menjelaskan nilai lebih toko Anda. Teks-teks ini tampil di bagian atas section sebelum daftar keunggulan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-why-choose-us-features"]',
            popover: {
                title: 'Daftar Fitur Keunggulan',
                description:
                    'Tambah, edit, atau hapus poin keunggulan (maks. 8). Setiap item berisi <b>ikon FontAwesome</b> (misal: <code>fa-solid fa-shield-halved</code>), <b>Judul Keunggulan</b> singkat, dan <b>Deskripsi</b> penjelasan singkat. Klik <b>"+ Tambah Poin"</b> untuk menambah item baru.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-why-choose-us-consultation"]',
            popover: {
                title: 'Blok CTA Konsultasi',
                description:
                    'Atur blok ajakan konsultasi di bagian bawah section: isi <b>judul CTA</b>, <b>deskripsi</b>, <b>teks tombol</b>, dan <b>link tombol</b> (misal: ke nomor WhatsApp CS). Blok ini mendorong pelanggan untuk menghubungi toko langsung.',
                side: 'top',
            },
        },
    ],
};
