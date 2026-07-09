import type { TourDefinition } from './index';

export const brandTour: TourDefinition = {
    id: 'brand',
    title: 'Brand / Merek Produk',
    description:
        'Cara mengelola daftar brand produk: menambah brand baru, mengisi form logo dan deskripsi, serta mengedit atau menghapus brand.',
    icon: 'Bookmark',
    routeName: 'master.brands.index',
    category: 'katalog',
    permission: 'brand-page',
    steps: [
        {
            element: '[data-tour="brand-table"]',
            popover: {
                title: 'Daftar Brand',
                description:
                    'Semua brand/merek produk ditampilkan beserta <b>logo, nama, urutan tampil</b>, dan status aktif. Brand aktif dapat dipilih saat membuat atau mengedit produk.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="brand-add-btn"]',
            popover: {
                title: 'Tambah Brand Baru',
                description:
                    'Klik tombol ini untuk membuka panel form tambah brand. Tekan <b>"Selanjutnya"</b> — panel akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="brand-add-btn"]',
            _clickDelay: 450,
        },
        {
            element: '[data-tour="brand-form-body"]',
            popover: {
                title: 'Form Brand',
                description:
                    'Isi <b>nama brand</b>, upload <b>logo</b> (disarankan PNG transparan), atur <b>urutan tampil</b> (angka kecil tampil lebih depan), pilih <b>status aktif</b>, dan tambahkan <b>deskripsi</b> opsional. Tekan <b>"Selanjutnya"</b> — panel akan ditutup otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="brand-sheet-close"]',
            _clickDelay: 400,
        },
        {
            element: '[data-tour="brand-table"]',
            popover: {
                title: 'Edit & Hapus Brand',
                description:
                    'Klik ikon <b>pensil</b> di baris brand untuk mengedit, atau ikon <b>tong sampah</b> untuk menghapus. Brand yang masih digunakan produk aktif tidak dapat dihapus sebelum produknya dipindahkan ke brand lain.',
                side: 'top',
            },
        },
    ],
};
