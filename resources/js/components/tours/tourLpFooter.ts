import type { TourDefinition } from './index';

export const lpFooterTour: TourDefinition = {
    id: 'lpFooter',
    title: 'LP — Footer Website',
    description:
        'Mengatur seluruh konten footer: logo, deskripsi, kontak, media sosial, brand partner marquee, kolom navigasi, copyright, dan link kebijakan.',
    icon: 'PanelBottom',
    routeName: 'landingpage.footer.index',
    category: 'landingpage',
    permission: 'landingpage-footer-page',
    steps: [
        {
            element: '[data-tour="lp-footer-info"]',
            popover: {
                title: 'Logo, Deskripsi & Kontak',
                description:
                    'Dua kartu di baris pertama: kartu kiri berisi <b>Logo Toko</b> (upload PNG/WebP, maks. 2 MB — klik area untuk mengganti) dan <b>Deskripsi Singkat</b> toko. Kartu kanan berisi <b>Informasi Kontak</b> yang mengisi kolom "Hubungi Kami" di footer: telepon/WhatsApp, email, jam operasional, dan alamat.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-footer-social"]',
            popover: {
                title: 'Media Sosial',
                description:
                    'Ikon dan URL akun media sosial toko yang tampil di kolom brand footer. Pilih <b>Platform</b> (WhatsApp, Instagram, YouTube, TikTok, Facebook, Twitter/X, LinkedIn) dari dropdown, lalu isi <b>URL Profil</b>-nya. Klik <b>"Tambah Platform"</b> untuk menambah, ikon tong sampah untuk menghapus (maks. 7).',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="lp-footer-brand-partner"]',
            popover: {
                title: 'Brand Partner',
                description:
                    'Pilih brand-brand yang tampil di <b>marquee/strip di atas footer</b> sebagai social proof kepercayaan. Klik nama brand untuk centang atau uncentang — brand yang tercentang (biru) akan masuk ke marquee. Brand dikelola di <b>Master → Brands</b>.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-footer-columns"]',
            popover: {
                title: 'Kolom Navigasi Footer',
                description:
                    'Kelola kolom-kolom link di footer (maks. 4 kolom). Tiap kolom punya <b>Judul Kolom</b> (UPPERCASE) dan daftar link — tiap link berisi <b>Label</b>, <b>URL</b>, dan opsi <b>Highlight</b> (centang untuk tampilkan ikon api 🔥 di link promosi). Klik <b>"Tambah Link"</b> untuk menambah baris, ikon tong sampah untuk menghapus. Kolom "Hubungi Kami" diisi otomatis dari data kontak.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-footer-copyright"]',
            popover: {
                title: 'Teks Copyright',
                description:
                    'Isi <b>teks copyright</b> yang tampil di pojok kiri bawah footer. Bisa menggunakan HTML: gunakan <code>&amp;copy;</code> untuk simbol © atau <code>&amp;amp;</code> untuk &. Preview hitam di bawah input menampilkan tampilan asli teks tersebut secara real-time.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-footer-policy"]',
            popover: {
                title: 'Link Kebijakan',
                description:
                    'Link-link legal yang tampil di sebelah copyright di baris paling bawah footer, misal: <b>Kebijakan Privasi</b>, <b>Syarat & Ketentuan</b>. Tiap item berisi <b>Label</b> (teks tampil) dan <b>URL</b> tujuan. Klik <b>"Tambah"</b> untuk menambah (maks. 5), klik <b>"Simpan Perubahan"</b> setelah selesai.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="lp-footer-preview"]',
            _scrollIntoView: true,
            popover: {
                title: 'Preview Footer',
                description:
                    'Pratinjau langsung tampilan footer di halaman publik — brand marquee, grid kolom, dan baris copyright — diperbarui otomatis setiap kamu mengubah data di atas. Gunakan ini untuk memastikan tata letak sudah sesuai sebelum menyimpan.',
                side: 'top',
            },
        },
    ],
};
