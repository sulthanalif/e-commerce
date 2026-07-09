import type { TourDefinition } from './index';

export const lpTestimonialTour: TourDefinition = {
    id: 'lpTestimonial',
    title: 'LP — Testimonial',
    description:
        'Mengelola ulasan pelanggan, skor rating, dan statistik kepercayaan yang ditampilkan di section testimonial halaman depan.',
    icon: 'MessageSquare',
    routeName: 'landingpage.testimonial.index',
    category: 'landingpage',
    permission: 'landingpage-testimonial-page',
    steps: [
        {
            element: '[data-tour="lp-testimonial-header"]',
            popover: {
                title: 'Judul Section',
                description:
                    'Isi <b>Subtitle Section</b> (teks kecil aksen di atas judul, misal: "DARI PELANGGAN KAMI") dan <b>Title Section</b> (judul utama besar, misal: "APA KATA MEREKA"). Kedua teks ini tampil di bagian atas section testimonial halaman publik.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-testimonial-rating"]',
            popover: {
                title: 'Ringkasan Rating',
                description:
                    'Atur angka kepercayaan yang tampil di stats bar bawah section: <b>Skor Rating</b> (misal: 4.9) yang ditampilkan besar bersama ikon bintang, dan <b>Total Ulasan</b> sebagai keterangan di bawahnya (misal: "dari 500+ ulasan").',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-testimonial-stats"]',
            popover: {
                title: 'Statistik Kepercayaan',
                description:
                    'Angka-angka pencapaian yang tampil berdampingan dengan skor rating di stats bar, misal: <b>5K+ PC TERJUAL</b>, <b>10+ TAHUN</b>. Tiap item memiliki <b>Value</b> (angka/teks singkat) dan <b>Label</b> (keterangan UPPERCASE). Klik <b>+</b> untuk menambah, ikon hapus untuk mengurangi.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-testimonial-list"]',
            popover: {
                title: 'Daftar Testimoni',
                description:
                    'Semua ulasan pelanggan yang ditampilkan di halaman depan. Tiap item berisi <b>inisial</b> (2–3 huruf), <b>warna avatar</b> (Biru/Oranye/Hijau/Ungu), <b>nama lengkap</b>, <b>peran/lokasi</b>, <b>rating bintang</b> (klik bintang untuk mengatur), dan <b>isi kesaksian</b>. Hover item untuk menampilkan tombol hapus di pojok kanan atas.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-testimonial-add-btn"]',
            popover: {
                title: 'Tambah Testimoni',
                description:
                    'Klik <b>"+ Tambah Testimoni"</b> untuk menambah ulasan baru. Formulir baru akan muncul di bawah daftar — isi semua field lalu klik <b>"Simpan Perubahan"</b> di pojok kanan atas halaman untuk menyimpan semua perubahan sekaligus.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-testimonial-preview"]',
            _scrollIntoView: true,
            popover: {
                title: 'Preview Tampilan Publik',
                description:
                    'Pratinjau langsung tampilan section testimoni di halaman publik — grid kartu ulasan dan stats bar — diperbarui otomatis setiap kali kamu mengubah data di atas. Tampilan preview menunjukkan maksimal 6 testimoni pertama.',
                side: 'top',
            },
        },
    ],
};
