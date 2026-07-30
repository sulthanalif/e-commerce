import type { TourDefinition } from './index';

export const loginScheduleTour: TourDefinition = {
    id: 'loginSchedule',
    title: 'Jadwal Login',
    description: 'Membatasi jam dan hari akun staff boleh masuk ke sistem.',
    icon: 'AlarmClock',
    routeName: 'login-schedule.index',
    category: 'akses',
    permission: 'login-schedule-page',
    steps: [
        {
            element: '[data-tour="login-schedule-status"]',
            popover: {
                title: 'Status Aturan',
                description:
                    'Saklar ini menentukan aturan berlaku atau tidak. Saat <b>dimatikan</b>, semua pengaturan di bawah <b>tetap tersimpan</b> tapi tidak berefek — siapa pun bisa login kapan saja. Tidak perlu menghapus konfigurasi hanya untuk menonaktifkan sementara.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="login-schedule-window"]',
            popover: {
                title: 'Jam & Hari',
                description:
                    'Jam kerja login dan hari mana saja yang berlaku. Di hari yang <b>tidak dicentang</b>, akun sasaran tidak bisa login sama sekali. Jendela yang melewati tengah malam (mis. 22:00–06:00) belum didukung.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="login-schedule-targets"]',
            popover: {
                title: 'Siapa yang Kena',
                description:
                    'Centang role, lalu tandai akun di dalamnya yang ingin <b>dikecualikan</b>. Di kartu paling bawah bisa ditambahkan akun lain di luar role tercentang. <b>Super admin selalu dikecualikan</b> — mustahil mengunci diri sendiri di luar jam kerja.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="login-schedule-status"]',
            popover: {
                title: 'Yang Terjadi Saat Jam Tutup',
                description:
                    'Login ditolak dengan pesan di form masuk. Sesi yang <b>masih terbuka</b> juga dikeluarkan: 10 menit sebelum tutup muncul banner hitung-mundur, lalu user otomatis logout. Ingatkan staff untuk menyimpan pekerjaannya.',
                side: 'bottom',
            },
        },
    ],
};
