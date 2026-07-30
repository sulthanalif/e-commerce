import type { TourDefinition } from './index';

export const pcOptionTour: TourDefinition = {
    id: 'pcOption',
    title: 'Budget & Kebutuhan',
    description:
        'Pilihan budget dan kebutuhan yang muncul di halaman Rakit PC, widget beranda, dan dropdown form paket.',
    icon: 'Wallet',
    routeName: 'master.pc-options.index',
    category: 'katalog',
    permission: 'pc-option-page',
    steps: [
        {
            element: '[data-tour="pc-option-tabs"]',
            popover: {
                title: 'Dua Master dalam Satu Halaman',
                description:
                    '<b>Budget Tier</b> mengisi langkah "Pilih Budget", <b>Kebutuhan</b> mengisi langkah "Untuk apa PC-nya". Keduanya juga jadi isi dropdown <b>Tipe</b> dan <b>Rentang Budget</b> di form Paket PC Builder, serta tombol di widget beranda — semuanya satu sumber.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="pc-option-tier-list"]',
            popover: {
                title: 'Batas Nominal Bukan Sekadar Label',
                description:
                    'Angka <b>batas bawah–batas atas</b> dipakai sistem untuk <b>menebak tier dari total harga komponen</b> — di mode "Otomatis" form paket dan saat pelanggan menyimpan rakitannya sendiri. Mengubah angkanya benar-benar mengubah perilaku, bukan cuma tulisan. Kosongkan batas atas untuk tier tertinggi.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="pc-option-tier-list"]',
            popover: {
                title: 'Kunci Terkunci Setelah Dibuat',
                description:
                    'Kolom <b>Kunci</b> (mis. <code>5-10jt</code>) tersimpan di tiap paket, jadi <b>tidak bisa diubah lagi</b> setelah disimpan — kalau diubah, paket lama akan kehilangan tiernya. Judul dan teks lain bebas diubah kapan saja. Item yang masih dipakai paket juga <b>tidak bisa dihapus</b>; nonaktifkan saja kalau ingin menyembunyikannya dari pilihan.',
                side: 'top',
            },
        },
    ],
};
