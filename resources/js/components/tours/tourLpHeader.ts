import type { TourDefinition } from './index';

export const lpHeaderTour: TourDefinition = {
    id: 'lpHeader',
    title: 'LP — Header & Navigasi',
    description:
        'Mengatur semua konten header website: kontak, mega-menu navigasi, hero slider, hot sale ticker, trust bar USP, dan live preview.',
    icon: 'Globe',
    routeName: 'landingpage.header.index',
    category: 'landingpage',
    permission: 'landingpage-header-page',
    steps: [
        {
            element: '[data-tour="lp-header-contact"]',
            popover: {
                title: 'Informasi Kontak',
                description:
                    'Isi <b>nomor WhatsApp / telepon</b> yang tampil di topbar, <b>email resmi</b> toko, dan <b>jam operasional</b> (misal: Senin–Sabtu, 09.00–21.00). Data ini muncul di pojok kanan topbar halaman publik.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-header-nav"]',
            popover: {
                title: 'Menu Navigasi (Mega-menu)',
                description:
                    'Tiap item menu memiliki <b>Judul</b>, <b>Link URL</b>, dan tombol <b>On Sale</b> (badge promo api). Klik <b>"Tambah Section"</b> untuk membuat kolom dropdown — tiap section punya <b>Label</b>, jumlah <b>Kolom</b> (2/3/4), dan item berupa <b>ikon FA, judul, deskripsi, dan link</b>. Menu tanpa section menjadi link langsung.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-header-jumbotron"]',
            popover: {
                title: 'Banner Hero / Slider',
                description:
                    'Tiap slide memiliki: <b>Gambar Banner</b>, <b>Judul Utama</b>, <b>Judul Aksen</b> (tampil biru), <b>Label Badge</b> + <b>Ikon Badge</b> (FA Class) yang tampil sebagai pill di atas judul, dan <b>Deskripsi</b>. Untuk tombol: <b>CTA 1</b> adalah tombol utama, <b>CTA 2</b> opsional — aktifkan toggle <b>"Mode WA"</b> agar link otomatis membuka WhatsApp. Klik <b>"Tambah Slide"</b> untuk menambah slide baru.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-header-hotsale"]',
            popover: {
                title: 'Pengumuman / Hot Sale Ticker',
                description:
                    'Item-item ini tampil bergiliran di <b>topbar gelap</b> paling atas halaman publik. Tiap item terdiri dari <b>ikon FA</b>, <b>Title</b> (label pendek), dan <b>Value</b> (nilai/keterangan) — misal: ikon api, "Gajian Sale", "Diskon s/d 50%".',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-header-trustbar"]',
            popover: {
                title: 'Trust Bar (USP)',
                description:
                    'Empat item keunggulan yang tampil di <b>strip putih di bawah hero slider</b>. Tiap item terdiri dari <b>ikon FA</b>, <b>Judul</b>, dan <b>Sub Judul</b> — misal: perisai, "Garansi Resmi", "Semua produk bergaransi produsen".',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-header-preview"]',
            _scrollIntoView: true,
            popover: {
                title: 'Live Preview Header',
                description:
                    'Pratinjau langsung tampilan header di halaman publik — topbar, navbar, hero slide pertama, dan trust bar — diperbarui otomatis setiap kali kamu mengubah data di atas. Klik <b>"Simpan Perubahan"</b> di pojok kanan atas untuk menerapkan ke website.',
                side: 'top',
            },
        },
    ],
};
