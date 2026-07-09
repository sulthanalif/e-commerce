import type { TourDefinition } from './index';

export const activityLogTour: TourDefinition = {
    id: 'activityLog',
    title: 'Log Aktivitas',
    description:
        'Audit trail seluruh aksi admin: siapa, kapan, modul apa, dan aksi apa yang dilakukan — tidak bisa dimanipulasi.',
    icon: 'ClipboardList',
    routeName: 'activity-logs.index',
    category: 'akses',
    permission: 'activity-log-page',
    steps: [
        {
            element: '[data-tour="log-filter"]',
            popover: {
                title: 'Filter Log Aktivitas',
                description:
                    'Saring log menggunakan kombinasi filter berikut:<br>• <b>Cari</b>: ketik kata kunci deskripsi, nama aktor, atau alamat IP<br>• <b>Modul</b>: pilih modul tertentu (Produk, Pesanan, Pengguna, dll.)<br>• <b>Aksi</b>: filter berdasarkan jenis tindakan (login, create, update, delete, dll.)<br>• <b>Pengguna</b>: filter log milik admin tertentu<br>• <b>Dari / Sampai Tanggal</b>: rentang waktu log<br>Klik <b>"Filter"</b> untuk menerapkan, ikon <b>X</b> untuk mereset semua filter.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="log-table"]',
            popover: {
                title: 'Tabel Rekam Jejak',
                description:
                    'Setiap baris mencatat satu aksi dengan kolom:<br>• <b>Waktu</b>: tanggal dan jam aksi terjadi<br>• <b>Aktor</b>: nama admin yang melakukan (atau "System" untuk aksi otomatis)<br>• <b>Modul</b>: bagian aplikasi yang terpengaruh<br>• <b>Aksi</b>: badge berwarna menunjukkan jenis tindakan — <b>hijau</b> (create/login), <b>abu</b> (update/logout), <b>merah</b> (delete/cancel)<br>• <b>Deskripsi</b>: ringkasan aksi beserta nama data yang berubah<br>• <b>IP Address</b>: alamat IP browser saat aksi dilakukan<br><br>Log ini <b>hanya bisa dibaca</b> — tidak ada tombol hapus atau edit.',
                side: 'top',
            },
        },
    ],
};
