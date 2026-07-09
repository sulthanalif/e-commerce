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
                    'Isi <b>nama paket</b>, pilih <b>kategori penggunaan</b> (Gaming, Office, Editing, Content Creator), tambahkan <b>deskripsi</b>, dan upload <b>gambar utama</b> paket untuk ditampilkan di halaman PC Builder.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="pc-package-form-components"]',
            popover: {
                title: 'Pilih Komponen Produk',
                description:
                    'Tambahkan produk yang menjadi komponen paket (misal: Prosesor, Motherboard, RAM, SSD, GPU, Casing, PSU). Cari produk menggunakan kolom pencarian, lalu klik untuk menambahkan. Total harga paket dihitung <b>otomatis</b> berdasarkan komponen yang dipilih.',
                side: 'top',
            },
        },
    ],
};
