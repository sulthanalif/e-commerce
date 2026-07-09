import type { TourDefinition } from './index';

export const manajemenAksesTour: TourDefinition = {
    id: 'manajemenAkses',
    title: 'Pengguna & Hak Akses',
    description:
        'Cara mengelola akun admin, menetapkan role, mengatur izin akses fitur, dan memantau log aktivitas.',
    icon: 'ShieldCheck',
    routeName: 'users.index',
    category: 'akses',
    permission: [
        'user-page',
        'role-page',
        'permission-page',
        'activity-log-page',
    ],
    steps: [
        {
            element: '[data-tour="users-table"]',
            popover: {
                title: 'Daftar Pengguna Admin',
                description:
                    'Semua akun admin panel. Kolom <b>Status</b> menampilkan toggle aktif/nonaktif (toggle langsung di tabel). Kolom <b>Peran</b> menampilkan badge role yang dimiliki pengguna.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="users-add-btn"]',
            popover: {
                title: 'Tambah Pengguna Baru',
                description:
                    'Klik untuk membuka panel form pengguna baru. Tekan <b>"Selanjutnya"</b> — panel akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="users-add-btn"]',
            _clickDelay: 450,
        },
        {
            element: '[data-tour="users-form-header"]',
            popover: {
                title: 'Form Pengguna',
                description:
                    'Isi <b>nama lengkap, alamat email</b>, pilih <b>peran (role)</b> dari dropdown, dan buat <b>password</b>. Role menentukan menu dan fitur apa yang bisa diakses pengguna ini. Tekan <b>"Selanjutnya"</b> — panel akan ditutup otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="users-sheet-close"]',
            _clickDelay: 400,
        },
        {
            element: '[data-tour="users-table"]',
            popover: {
                title: 'Edit & Nonaktifkan Pengguna',
                description:
                    'Klik ikon <b>tiga titik (⋮)</b> untuk membuka menu: <b>Edit Pengguna</b> atau <b>Hapus</b>. Saat <b>mode edit</b>: biarkan field password kosong jika tidak ingin mengubah password lama.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="access-nav-roles"]',
            popover: {
                title: 'Manajemen Role (Hak Akses)',
                description:
                    'Role mengelompokkan sekumpulan izin. Contoh: role <b>"Sales"</b> hanya bisa melihat pesanan miliknya, sementara <b>"Superadmin"</b> bisa mengakses semua fitur. Buat role baru atau edit permission yang ada.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="access-nav-permissions"]',
            popover: {
                title: 'Daftar Izin (Permissions)',
                description:
                    'Setiap fitur admin memiliki permission tersendiri (misal: <b>product-page, order-page</b>). Permission ditetapkan ke Role — tidak langsung ke User. Hindari mengubah nama permission yang sudah ada.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="access-nav-logs"]',
            popover: {
                title: 'Log Aktivitas (Audit Trail)',
                description:
                    'Setiap perubahan data (buat, ubah, hapus) tercatat otomatis: <b>siapa pengguna, kapan, modul apa, dan data apa yang berubah</b>. Log ini tidak bisa dihapus — sangat berguna untuk investigasi insiden.',
                side: 'right',
            },
        },
    ],
};
