import type { TourDefinition } from './index';

export const permissionsTour: TourDefinition = {
    id: 'permissions',
    title: 'Manajemen Izin (Permission)',
    description:
        'Cara melihat, menambah, mengedit, dan menghapus izin akses individual yang digunakan oleh role.',
    icon: 'KeyRound',
    routeName: 'permissions.index',
    category: 'akses',
    permission: 'permission-page',
    steps: [
        {
            element: '[data-tour="permissions-table"]',
            popover: {
                title: 'Daftar Izin (Permission)',
                description:
                    'Semua izin yang tersedia dalam sistem, ditampilkan dengan format <code>resource-aksi</code> (misal: <b>product-create</b>, <b>order-page</b>, <b>user-delete</b>). Izin-izin ini yang nantinya <b>dicentang di form Role</b> untuk membentuk hak akses. Klik ikon <b>⋯</b> untuk mengedit nama atau menghapus izin.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="permissions-add-btn"]',
            popover: {
                title: 'Tambah Izin Baru',
                description:
                    'Klik untuk membuka panel form tambah izin. Tekan <b>"Selanjutnya"</b> — panel akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="permissions-add-btn"]',
            _clickDelay: 450,
        },
        {
            element: '[data-tour="permissions-form-body"]',
            popover: {
                title: 'Form Tambah / Edit Izin',
                description:
                    'Isi <b>Nama Izin</b> menggunakan konvensi <code>resource-aksi</code>, misalnya <b>report-export</b> atau <b>product-import</b>. Nama yang konsisten memudahkan pengelompokan di form Role. Hindari mengubah nama izin yang sudah dipakai oleh role aktif — ini akan memutus akses pengguna yang memiliki role tersebut.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="permissions-sheet-close"]',
            _clickDelay: 400,
        },
        {
            element: '[data-tour="permissions-table"]',
            popover: {
                title: 'Edit & Hapus Izin',
                description:
                    'Klik ikon <b>⋯</b> untuk membuka menu: <b>Edit Permission</b> (ubah nama izin) atau <b>Delete Permission</b> (hapus permanen). <b>Perhatian:</b> menghapus atau mengganti nama izin yang sedang digunakan oleh role aktif akan langsung mencabut akses tersebut dari semua pengguna yang memiliki role itu.',
                side: 'top',
            },
        },
    ],
};
