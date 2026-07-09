import type { TourDefinition } from './index';

export const rolesTour: TourDefinition = {
    id: 'roles',
    title: 'Manajemen Hak Akses (Role)',
    description:
        'Cara membuat role baru, mengatur izin akses per fitur, mengedit, dan menghapus role yang ada.',
    icon: 'Shield',
    routeName: 'roles.index',
    category: 'akses',
    permission: 'role-page',
    steps: [
        {
            element: '[data-tour="roles-table"]',
            popover: {
                title: 'Daftar Hak Akses (Role)',
                description:
                    'Semua role yang tersedia di sistem. Kolom <b>Permissions</b> menampilkan hingga 5 badge izin yang dimiliki role tersebut — jika lebih dari 5, tampil label <b>"+N more"</b>. Klik ikon <b>⋯</b> untuk <b>Edit</b> atau <b>Hapus</b> role. Role yang sudah dipakai pengguna tidak bisa dihapus sembarangan.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="roles-add-btn"]',
            popover: {
                title: 'Tambah Hak Akses Baru',
                description:
                    'Klik untuk membuka form pembuatan role baru. Tekan <b>"Selanjutnya"</b> untuk lanjut ke form.',
                side: 'left',
            },
            _navigateTo: 'roles.create',
        },
        {
            element: '[data-tour="roles-form-name"]',
            popover: {
                title: 'Nama Hak Akses',
                description:
                    'Isi <b>Nama Hak Akses</b> yang deskriptif — misalnya <b>"Admin"</b>, <b>"Sales"</b>, <b>"Operator Gudang"</b>. Nama ini akan muncul di dropdown saat membuat atau mengedit pengguna.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="roles-form-permissions"]',
            popover: {
                title: 'Izin Akses per Modul',
                description:
                    'Izin dikelompokkan per modul (Dashboard, Katalog, Halaman Depan, dll.). Di tiap grup ada <b>checkbox "Pilih Semua"</b> untuk centang seluruh izin grup sekaligus. Checkbox <b>"Pilih Semua"</b> di pojok kanan atas header card untuk centang semua izin sekaligus.<br><br>Setiap izin memiliki nama format <code>resource-aksi</code>, misalnya <b>product-create</b> (boleh tambah produk), <b>order-page</b> (boleh lihat pesanan). Klik <b>"Simpan"</b> setelah selesai.',
                side: 'top',
            },
        },
    ],
};
