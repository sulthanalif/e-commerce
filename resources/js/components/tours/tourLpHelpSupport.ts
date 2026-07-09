import type { TourDefinition } from './index';

export const lpHelpSupportTour: TourDefinition = {
    id: 'lpHelpSupport',
    title: 'LP — Help & Support',
    description:
        'Mengelola konten drawer bantuan di halaman depan: hero card, WhatsApp, kontak lain, FAQ, dan teks footer drawer.',
    icon: 'LifeBuoy',
    routeName: 'landingpage.help-support.index',
    category: 'landingpage',
    permission: 'landingpage-help-support-page',
    steps: [
        {
            element: '[data-tour="lp-help-support-header"]',
            popover: {
                title: 'Hero Card Drawer',
                description:
                    'Isi <b>Judul</b> (misal: "Ada yang bisa kami bantu?") dan <b>Subjudul</b> yang tampil di kartu biru atas drawer bantuan. Di bawahnya: toggle <b>Status Tim Online</b> (menampilkan indikator hijau), <b>Jam Buka</b> dan <b>Jam Tutup</b> untuk menentukan kapan indikator menyala secara otomatis, serta <b>Label Status Online</b> (misal: "Tim online sekarang").',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-help-support-contact"]',
            popover: {
                title: 'WhatsApp',
                description:
                    'Konfigurasi tombol chat WhatsApp di drawer: isi <b>Nomor WhatsApp</b> (format internasional tanpa +, misal: 6281288977479), <b>Pesan Default</b> yang langsung terisi saat pelanggan membuka chat, <b>Label Tombol</b> (misal: "Chat via WhatsApp"), dan <b>Deskripsi Tombol</b> (misal: "Respon cepat dalam hitungan menit").',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-help-support-other-contact"]',
            popover: {
                title: 'Kontak Lain',
                description:
                    'Isi <b>Nomor Telepon</b> dan <b>Email</b> toko yang ditampilkan sebagai opsi kontak tambahan di drawer selain tombol WhatsApp. Keduanya ditampilkan sebagai kotak klik-to-call dan klik-to-email di halaman publik.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-help-support-faq"]',
            popover: {
                title: 'FAQ Populer',
                description:
                    'Pertanyaan & jawaban yang ditampilkan di bagian bawah drawer bantuan (maks. 8 item). Tiap item berisi <b>Pertanyaan</b> dan <b>Jawaban</b>. Klik <b>"+ Tambah Pertanyaan"</b> untuk menambah, ikon tong sampah untuk menghapus. FAQ yang sering ditanya membantu pelanggan menemukan jawaban tanpa perlu menghubungi tim.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-help-support-footer"]',
            popover: {
                title: 'Teks Footer Drawer',
                description:
                    'Isi <b>teks kecil</b> yang tampil di bagian paling bawah drawer bantuan — biasanya tagline atau keterangan garansi singkat, misal: "Jaya PC — Garansi resmi semua produk."',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-help-support-preview"]',
            popover: {
                title: 'Preview Drawer Bantuan',
                description:
                    'Pratinjau langsung tampilan drawer bantuan di halaman publik — hero card, tombol WhatsApp, kontak, dan daftar FAQ — diperbarui otomatis setiap kamu mengubah data di atas. Klik <b>"Simpan Perubahan"</b> di pojok kanan atas untuk menerapkan ke website.',
                side: 'top',
            },
        },
    ],
};
