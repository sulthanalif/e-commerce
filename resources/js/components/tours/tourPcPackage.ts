import type { TourDefinition } from './index';

export const pcPackageTour: TourDefinition = {
    id: 'pcPackage',
    title: 'Paket PC Builder',
    description:
        'Cara membuat dan mengelola paket bundling komputer (combo komponen) yang tampil di halaman PC Builder pelanggan.',
    icon: 'Package',
    routeName: 'master.pc-packages.index',
    category: 'katalog',
    permission: 'brand-page',
    steps: [
        {
            element: '[data-tour="pc-package-table"]',
            popover: {
                title: 'Daftar Paket PC',
                description:
                    'Semua paket bundling PC yang telah dibuat. Setiap paket berisi kombinasi komponen produk (CPU, RAM, SSD, GPU, dll.) dengan estimasi total harga dan status tampil di website.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-package-add-btn"]',
            popover: {
                title: 'Buat Paket Baru',
                description:
                    'Klik tombol ini untuk membuka form pembuatan paket PC baru. Tekan <b>"Selanjutnya"</b> untuk melanjutkan ke form.',
                side: 'left',
            },
            _navigateTo: 'master.pc-packages.create',
        },
        {
            element: '[data-tour="pc-package-form-info"]',
            popover: {
                title: 'Informasi Paket',
                description:
                    'Isi <b>nama paket</b>, pilih <b>Kategori Builder</b> (PC, PC Mini, PC AIO), <b>Tipe Penggunaan</b>, dan <b>Rentang Budget</b>. Isi dua dropdown terakhir datang dari <b>Katalog → Budget &amp; Kebutuhan</b> — tambah pilihan di sana, langsung muncul di sini. Pilih <b>Otomatis</b> pada budget kalau ingin tiernya ditebak dari total harga komponen.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="pc-package-form-components"]',
            popover: {
                title: 'Pilih Komponen Produk',
                description:
                    'Slot yang tampil di sini <b>mengikuti Kategori Builder</b> yang dipilih di atas, bukan daftar tetap — mengganti kategorinya akan mengganti daftar slotnya juga. Cari produk lalu klik untuk menambahkan; slot bertanda boleh diisi <b>beberapa komponen berbeda</b> (mis. SSD + HDD), dan tiap komponen punya jumlahnya sendiri. Total harga dihitung <b>otomatis</b>.',
                side: 'top',
            },
        },
    ],
};
