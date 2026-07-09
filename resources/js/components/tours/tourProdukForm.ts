import type { TourDefinition } from './index';

export const produkFormTour: TourDefinition = {
    id: 'produkForm',
    title: 'Katalog Produk — Form Tambah/Edit',
    description:
        'Panduan lengkap mengisi form produk: galeri foto, informasi utama, spesifikasi, varian SKU, harga, dan stok.',
    icon: 'PackagePlus',
    routeName: 'master.products.create',
    category: 'katalog',
    permission: 'product-page',
    steps: [
        {
            element: '[data-tour="product-form-gallery"]',
            popover: {
                title: 'Galeri Produk',
                description:
                    'Upload foto dan video produk di sini. Gambar bisa di-<b>drag</b> untuk mengubah urutan tampilan. Rekomendasi: minimal 3 foto dari berbagai sudut dengan rasio 1:1.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="product-form-info"]',
            popover: {
                title: 'Informasi Utama',
                description:
                    'Isi <b>kode toko</b> (kode internal), pilih <b>Kategori</b> dan <b>Brand</b>, lalu masukkan <b>Nama Produk</b> dan <b>Deskripsi Singkat</b> yang tampil di listing produk.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="product-form-description"]',
            popover: {
                title: 'Deskripsi Lengkap',
                description:
                    'Editor teks kaya untuk deskripsi produk lengkap. Mendukung <b>heading, bold, italic, tabel, gambar, dan embed video YouTube</b>. Deskripsi yang baik meningkatkan konversi penjualan.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-form-specs"]',
            popover: {
                title: 'Spesifikasi Teknis',
                description:
                    'Tambahkan section spesifikasi (contoh: "Prosesor", "Memori"). Klik <b>"+ Tambah Section"</b> lalu isi pasangan label dan nilai untuk setiap spesifikasi teknis produk.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-form-performance"]',
            popover: {
                title: 'Data Performa (Opsional)',
                description:
                    'Khusus produk PC/laptop: tambahkan data performa <b>gaming</b> (FPS per resolusi 1080p/1440p/4K), <b>office</b>, atau <b>editing</b> per aplikasi. Data ini ditampilkan di halaman produk sebagai benchmark.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-form-tags"]',
            popover: {
                title: 'Garansi & Tag',
                description:
                    'Isi <b>masa garansi</b> (contoh: "1 Tahun Garansi Resmi") dan tambahkan <b>tag</b> untuk memudahkan pencarian dan kategorisasi produk di toko.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-form-variants"]',
            popover: {
                title: 'Konfigurasi Varian',
                description:
                    'Tambahkan atribut varian (contoh: "Warna: Hitam, Putih, Abu" atau "RAM: 8GB, 16GB"). Tabel SKU akan dibuat <b>otomatis</b> berdasarkan semua kombinasi atribut yang ditambahkan.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="product-form-sku-table"]',
            popover: {
                title: 'Tabel SKU — Harga & Stok',
                description:
                    'Isi <b>harga jual, stok, berat, dimensi (P×L×T)</b>, dan gambar khusus untuk setiap varian SKU. Kolom ini <b>wajib diisi</b> — produk tidak dapat disimpan jika ada SKU tanpa harga.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="product-form-submit"]',
            popover: {
                title: 'Simpan Produk',
                description:
                    'Klik <b>"Simpan Produk"</b> untuk menyimpan. Produk akan langsung tersedia di toko jika statusnya aktif. Gunakan <b>"Reset Form"</b> untuk membersihkan semua isian.',
                side: 'top',
            },
        },
    ],
};
