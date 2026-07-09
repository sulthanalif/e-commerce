import type { TourDefinition } from './index';

export const reviewsTour: TourDefinition = {
    id: 'reviews',
    title: 'Ulasan Produk',
    description:
        'Cara memoderasi ulasan pelanggan: menyetujui atau menolak ulasan, memfilter berdasarkan rating dan status, serta menghapus ulasan yang tidak sesuai.',
    icon: 'Star',
    routeName: 'master.reviews.index',
    category: 'katalog',
    permission: 'review-page',
    steps: [
        {
            element: '[data-tour="reviews-auto-approve"]',
            popover: {
                title: 'Persetujuan Otomatis',
                description:
                    'Toggle ini mengatur apakah ulasan dari pelanggan <b>langsung tampil di publik</b> (aktif) atau harus <b>disetujui manual</b> oleh admin terlebih dahulu (nonaktif). Pengaturan ini berlaku global untuk semua ulasan baru.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="reviews-table"]',
            popover: {
                title: 'Daftar Ulasan Produk',
                description:
                    'Semua ulasan yang dikirim pelanggan tampil di sini, lengkap dengan <b>nama reviewer, produk, rating bintang, isi ulasan</b>, dan <b>status persetujuan</b>. Ulasan berstatus <b>Menunggu</b> belum terlihat publik.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="reviews-filter"]',
            popover: {
                title: 'Filter Ulasan',
                description:
                    'Gunakan filter <b>Rating</b> untuk melihat ulasan berdasarkan jumlah bintang (1–5), dan filter <b>Status</b> untuk memisahkan ulasan yang sudah <b>Disetujui</b> dengan yang masih <b>Menunggu</b> moderasi.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="reviews-table"]',
            popover: {
                title: 'Tabel Ulasan & Media',
                description:
                    'Setiap baris menampilkan detail ulasan termasuk <b>foto/video</b> yang dilampirkan pelanggan. Klik thumbnail media untuk membuka <b>lightbox</b> — tampilan penuh dengan navigasi antar file. Gunakan menu <b>tiga titik (⋮)</b> untuk <b>Setujui / Tolak</b> atau hapus satu ulasan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="reviews-bulk"]',
            popover: {
                title: 'Aksi Massal (Bulk)',
                description:
                    'Centang beberapa ulasan menggunakan kolom checkbox, lalu gunakan tombol di bar ini untuk: <b>Setujui Semua</b> (tampilkan sekaligus), <b>Tolak Semua</b> (sembunyikan dari publik), atau <b>Hapus Semua</b> (permanen, perlu konfirmasi). Bar ini muncul otomatis saat ada ulasan yang dipilih.',
                side: 'bottom',
            },
        },
    ],
};
