import type { TourDefinition } from './index';

export const manajemenAksesTour: TourDefinition = {
    id: 'manajemenAkses',
    title: 'Pengguna & Hak Akses',
    description: 'Cara mengelola akun admin, menetapkan role, mengatur izin akses fitur, dan memantau log aktivitas.',
    icon: 'ShieldCheck',
    routeName: 'users.index',
    permission: ['user-page', 'role-page', 'permission-page', 'activity-log-page'],
    steps: [
        {
            element: '[data-tour="users-table"]',
            popover: {
                title: 'Daftar Pengguna Admin',
                description: 'Semua akun admin panel. Kolom <b>Status</b> menampilkan toggle aktif/nonaktif (toggle langsung di tabel). Kolom <b>Peran</b> menampilkan badge role yang dimiliki pengguna.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="users-add-btn"]',
            popover: {
                title: 'Tambah Pengguna Baru',
                description: 'Klik untuk membuka form di panel kanan. Isi <b>nama lengkap, alamat email</b>, pilih <b>peran (role)</b>, dan buat <b>password</b>. Role menentukan menu dan fitur apa yang bisa diakses.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="users-form"]',
            popover: {
                title: 'Form Edit Pengguna',
                description: 'Panel sheet muncul dari kanan untuk tambah atau edit pengguna. Saat <b>mode edit</b>: biarkan field password kosong jika tidak ingin mengubah password lama.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="access-nav-roles"]',
            popover: {
                title: 'Manajemen Role (Hak Akses)',
                description: 'Role mengelompokkan sekumpulan izin. Contoh: role <b>"Sales"</b> hanya bisa melihat pesanan miliknya, sementara <b>"Superadmin"</b> bisa mengakses semua fitur. Buat role baru atau edit permission yang ada.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="access-nav-permissions"]',
            popover: {
                title: 'Daftar Izin (Permissions)',
                description: 'Setiap fitur admin memiliki permission tersendiri (misal: <b>product-page, order-page</b>). Permission ditetapkan ke Role — tidak langsung ke User. Hindari mengubah nama permission yang sudah ada.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="access-nav-logs"]',
            popover: {
                title: 'Log Aktivitas (Audit Trail)',
                description: 'Setiap perubahan data (buat, ubah, hapus) tercatat otomatis: <b>siapa pengguna, kapan, modul apa, dan data apa yang berubah</b>. Log ini tidak bisa dihapus — sangat berguna untuk investigasi insiden.',
                side: 'right',
            },
        },
    ],
};
