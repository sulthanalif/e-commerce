import type { TourDefinition } from './index';

export const lpGamingPcTour: TourDefinition = {
    id: 'lpGamingPc',
    title: 'LP — Gaming PC Configurator',
    description: 'Mengatur konten section Gaming PC: teks hero, statistik angka, opsi budget & kebutuhan untuk configurator, serta media visual latar dan gambar PC.',
    icon: 'Gamepad2',
    routeName: 'landingpage.gaming-pc.index',
    category: 'landingpage',
    permission: 'landingpage-page',
    steps: [
        {
            element: '[data-tour="lp-gaming-pc-form"]',
            popover: {
                title: 'Konten Hero',
                description: 'Isi <b>Judul Utama (Headline)</b> yang tampil besar di banner, dan <b>Deskripsi Hero</b> sebagai kalimat pendukung yang menjelaskan layanan PC Configurator kepada pengunjung.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-stats"]',
            popover: {
                title: 'Statistik',
                description: 'Angka-angka pencapaian yang tampil di bawah teks hero, misal: <b>5K+ Pelanggan</b>, <b>10+ Tahun Pengalaman</b>. Tiap item memiliki <b>Nilai</b> (angka/teks singkat) dan <b>Label</b> (keterangan). Klik <b>+</b> untuk menambah, ikon tong sampah untuk menghapus.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-items"]',
            popover: {
                title: 'Opsi Budget & Kebutuhan',
                description: 'Dua panel ini mengisi tombol-tombol di PC Configurator. <b>Pilihan Budget</b>: tiap item punya <b>ID</b> (dipakai di URL query, misal: <code>5-10jt</code>) dan <b>Label tampil</b> (misal: Rp 5–10 Juta). <b>Kebutuhan</b>: tiap item punya <b>ID</b>, <b>ikon FontAwesome</b> (misal: <code>fa-solid fa-gamepad</code>), dan <b>Label</b> (misal: Gaming).',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-media"]',
            popover: {
                title: 'Media Visual',
                description: 'Upload dua gambar untuk halaman PC Builder: <b>Main Background Image</b> (gambar latar belakang penuh — disarankan landscape gelap agar teks tetap terbaca) dan <b>Configurator PC Image</b> (foto rakitan PC yang tampil di sisi kanan hero). Klik area upload atau tombol <b>"Ganti"</b> untuk memilih file baru.',
                side: 'left',
            },
        },
        {
            element: '[data-tour="lp-gaming-pc-save"]',
            popover: {
                title: 'Simpan Perubahan',
                description: 'Klik <b>"Simpan Perubahan"</b> setelah selesai mengatur semua konten di atas. Perubahan akan langsung diterapkan ke halaman Gaming PC Builder di website publik.',
                side: 'bottom',
            },
        },
    ],
};
