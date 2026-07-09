import type { TourDefinition } from './index';

export const usersTour: TourDefinition = {
    id: 'users',
    title: 'Manajemen Pengguna',
    description:
        'Cara menambah, mengedit, mengaktifkan/menonaktifkan, dan menghapus akun admin panel.',
    icon: 'Users',
    routeName: 'users.index',
    category: 'akses',
    permission: 'user-page',
    steps: [
        {
            element: '[data-tour="users-table"]',
            popover: {
                title: 'Daftar Pengguna Admin',
                description:
                    'Semua akun yang bisa login ke panel admin. Kolom <b>Roles</b> menampilkan badge peran yang dimiliki. Kolom <b>Status</b> — klik tombol <b>Aktif/Non-aktif</b> langsung di tabel untuk mengaktifkan atau menonaktifkan akun tanpa perlu masuk ke form edit. Kolom <b>Verif. Email</b> menunjukkan apakah email sudah dikonfirmasi.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="users-add-btn"]',
            popover: {
                title: 'Tambah Pengguna Baru',
                description:
                    'Klik untuk membuka panel form pengguna. Tekan <b>"Selanjutnya"</b> — panel akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="users-add-btn"]',
            _clickDelay: 450,
        },
        {
            element: '[data-tour="users-form-header"]',
            popover: {
                title: 'Form Tambah / Edit Pengguna',
                description:
                    'Isi <b>Nama Lengkap</b> dan <b>Alamat Email</b> pengguna. Pilih <b>Peran</b> dari dropdown — peran menentukan menu dan fitur apa yang bisa diakses. Buat <b>Kata Sandi</b> awal untuk pengguna (saat edit: kosongkan jika tidak ingin mengubah password lama). Klik <b>"Simpan"</b> untuk menyimpan.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="users-sheet-close"]',
            _clickDelay: 400,
        },
        {
            element: '[data-tour="users-table"]',
            popover: {
                title: 'Edit & Hapus Pengguna',
                description:
                    'Klik ikon <b>⋯</b> di kolom aksi untuk membuka menu: <b>Edit User</b> (membuka panel form dengan data yang sudah terisi) atau <b>Delete User</b> (menghapus akun — tindakan tidak bisa dibatalkan). Saat mode edit, biarkan kolom <b>Kata Sandi</b> kosong jika tidak ingin menggantinya.',
                side: 'top',
            },
        },
    ],
};
