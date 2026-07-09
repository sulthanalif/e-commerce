import type { TourDefinition } from './index';

export const ipBlacklistTour: TourDefinition = {
    id: 'ipBlacklist',
    title: 'IP Blacklist',
    description:
        'Cara memblokir alamat IP mencurigakan, mengatur durasi blokir sementara atau permanen, dan memantau status aktif tiap entri.',
    icon: 'ShieldOff',
    routeName: 'ip-blacklists.index',
    category: 'akses',
    permission: 'ip-blacklist-page',
    steps: [
        {
            element: '[data-tour="ip-blacklist-stats"]',
            popover: {
                title: 'Ringkasan Status Blokir',
                description:
                    'Tiga kartu statistik secara real-time:<br>• <b>Total Diblokir</b> — semua entri dalam daftar<br>• <b>Aktif</b> — sedang memblokir dan belum kadaluarsa<br>• <b>Permanen</b> — diblokir selamanya tanpa batas waktu',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="ip-blacklist-table"]',
            popover: {
                title: 'Daftar IP yang Diblokir',
                description:
                    'Setiap baris menampilkan:<br>• <b>IP Address</b> — format monospace<br>• <b>Tipe</b> — Sementara atau Permanen<br>• <b>Berlaku Hingga</b> — tanggal berakhir, atau "Selamanya" jika permanen; tampil dicoret jika sudah kadaluarsa<br>• <b>Alasan</b> — catatan admin<br>• <b>Status</b> — toggle Aktif/Nonaktif yang bisa diklik langsung, badge kuning bila kadaluarsa<br>• <b>Diblokir Oleh</b> — nama admin atau "Sistem"',
                side: 'top',
            },
        },
        {
            element: '[data-tour="ip-blacklist-add-btn"]',
            popover: {
                title: 'Blokir IP Baru',
                description:
                    'Klik untuk membuka form pemblokiran. Tekan <b>"Selanjutnya"</b> — form akan terbuka otomatis.',
                side: 'left',
            },
            _clickBeforeNext: '[data-tour="ip-blacklist-add-btn"]',
            _clickDelay: 400,
        },
        {
            element: '[data-tour="ip-blacklist-form"]',
            popover: {
                title: 'Form Blokir IP',
                description:
                    'Isi tiga field berikut:<br>• <b>IP Address</b> — wajib diisi, contoh: <code>103.12.45.67</code><br>• <b>Berlaku Hingga</b> — pilih tanggal & jam menggunakan date picker; <b>kosongkan untuk blokir permanen</b><br>• <b>Alasan</b> — opsional, catatan referensi admin<br><br>Klik <b>"Blokir IP"</b> untuk menyimpan. Tekan <b>"Selesai"</b> — form akan ditutup otomatis.',
                side: 'right',
            },
            _clickBeforeNext: '[data-tour="ip-blacklist-form-cancel"]',
            _clickDelay: 400,
        },
    ],
};
