import type { TourDefinition } from './index';

export const lpWhyChooseUsTour: TourDefinition = {
    id: 'lpWhyChooseUs',
    title: 'LP — Keunggulan Kami',
    description: 'Mengatur section "Keunggulan Kami" / Why Choose Us: judul, daftar fitur keunggulan dengan ikon, dan blok konsultasi CTA.',
    icon: 'ThumbsUp',
    routeName: 'landingpage.why-choose-us.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-why-choose-us-header"]',
            popover: {
                title: 'Judul & Deskripsi Section',
                description: 'Isi <b>subjudul</b> (misal: "KEUNGGULAN KAMI"), <b>judul utama</b> section, dan <b>deskripsi</b> singkat yang menjelaskan nilai lebih toko Anda. Upload juga <b>gambar pendukung</b> yang tampil di samping daftar keunggulan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-why-choose-us-features"]',
            popover: {
                title: 'Daftar Fitur Keunggulan',
                description: 'Tambah, edit, atau hapus item keunggulan. Setiap item berisi <b>ikon FontAwesome</b> (misal: fa-solid fa-shield-halved), <b>judul singkat</b>, dan <b>deskripsi</b>. Klik <b>"+ Tambah Fitur"</b> untuk menambah item baru.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-why-choose-us-consultation"]',
            popover: {
                title: 'Blok CTA Konsultasi',
                description: 'Atur blok ajakan konsultasi di bagian bawah section: isi <b>judul CTA</b>, <b>deskripsi</b>, <b>teks tombol</b>, dan <b>link tombol</b> (misal: ke nomor WhatsApp CS). Blok ini mendorong pelanggan untuk menghubungi toko langsung.',
                side: 'top',
            },
        },
    ],
};
