import type { TourDefinition } from './index';

export const lpTestimonialTour: TourDefinition = {
    id: 'lpTestimonial',
    title: 'LP — Testimonial',
    description: 'Mengelola ulasan dan testimoni pelanggan yang ditampilkan di section testimonial halaman depan website.',
    icon: 'MessageSquare',
    routeName: 'landingpage.testimonial.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-testimonial-header"]',
            popover: {
                title: 'Judul Section Testimonial',
                description: 'Isi <b>judul section</b> dan <b>deskripsi singkat</b> yang tampil di atas daftar testimonial. Contoh: "Apa Kata Pelanggan Kami?" — judul yang relatable meningkatkan kepercayaan pengunjung.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-testimonial-list"]',
            popover: {
                title: 'Daftar Testimonial',
                description: 'Semua testimonial yang ditampilkan di halaman depan. Setiap item berisi <b>foto profil, nama pelanggan, rating bintang, posisi/jabatan</b>, dan <b>teks ulasan</b>.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-testimonial-add-btn"]',
            popover: {
                title: 'Tambah Testimonial',
                description: 'Klik untuk menambah testimonial baru. Isi <b>nama pelanggan</b>, <b>posisi/keterangan</b> (misal: "Mahasiswa ITB"), upload <b>foto profil</b>, beri <b>rating bintang</b>, dan tulis <b>teks testimoni</b>.',
                side: 'left',
            },
        },
    ],
};
