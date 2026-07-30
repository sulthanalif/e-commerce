import type { TourDefinition } from './index';

export const lpGamingPcTour: TourDefinition = {
    id: 'lpGamingPc',
    title: 'LP — Gaming PC Configurator',
    description:
        'Mengatur konten section Gaming PC: teks hero dan statistik angka. Opsi budget & kebutuhan kini di master tersendiri.',
    icon: 'Gamepad2',
    routeName: 'landingpage.gaming-pc.index',
    category: 'landingpage',
    permission: 'landingpage-gaming-pc-page',
    steps: [
        {
            element: '[data-tour="lp-gaming-pc-form"]',
            popover: {
                title: 'Konten Hero',
                description:
                    'Isi <b>Judul Utama (Headline)</b> yang tampil besar di banner, dan <b>Deskripsi Hero</b> sebagai kalimat pendukung yang menjelaskan layanan PC Configurator kepada pengunjung.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-stats"]',
            popover: {
                title: 'Statistik',
                description:
                    'Angka-angka pencapaian yang tampil di <b>stat bar di bawah hero beranda</b> — bukan di dalam widget configurator. Tiap item punya <b>Nilai</b> (angka/teks singkat) dan <b>Label</b> (keterangan). Klik <b>+</b> untuk menambah, ikon tong sampah untuk menghapus.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-moved"]',
            popover: {
                title: 'Opsi Budget & Kebutuhan Pindah',
                description:
                    'Tombol budget dan kebutuhan di widget ini <b>tidak lagi diatur di sini</b>. Keduanya sekarang satu master dengan halaman Rakit PC, di <b>Katalog → Budget &amp; Kebutuhan</b>. Begitu diubah di sana, widget beranda dan halaman <code>/pc-builder</code> ikut berubah bersamaan — dulu keduanya bisa berbeda dan tautannya diabaikan diam-diam.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-save"]',
            popover: {
                title: 'Simpan Perubahan',
                description:
                    'Klik <b>"Simpan Perubahan"</b> setelah selesai mengatur semua konten di atas. Perubahan akan langsung diterapkan ke halaman Gaming PC Builder di website publik.',
                side: 'bottom',
            },
        },
    ],
};
