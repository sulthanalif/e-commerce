import type { TourDefinition } from './index';

export const setelanPembayaranTour: TourDefinition = {
    id: 'setelanPembayaran',
    title: 'Setelan — Pembayaran',
    description:
        'Konfigurasi rekening transfer manual, PPN, biaya layanan, dan integrasi payment gateway Midtrans.',
    icon: 'CreditCard',
    routeName: 'admin-settings.payment.index',
    category: 'setelan',
    permission: 'setting-payment',
    steps: [
        {
            element: '[data-tour="setelan-bank-accounts"]',
            popover: {
                title: 'Rekening Transfer Manual',
                description:
                    'Daftar rekening bank tujuan transfer yang ditampilkan di halaman checkout pelanggan. Klik <b>"+ Tambah Rekening"</b> untuk menambahkan entri baru — isi <b>Nama Bank</b> (misal: BCA), <b>Nomor Rekening</b>, dan <b>Atas Nama</b>. Klik ikon <b>tempat sampah</b> untuk menghapus rekening. Bisa menambahkan lebih dari satu rekening sekaligus.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-ppn"]',
            popover: {
                title: 'Pajak (PPN)',
                description:
                    'Aktifkan <b>checkbox PPN</b> jika harga produk di toko dikenakan Pajak Pertambahan Nilai. Setelah diaktifkan, isi <b>Persentase PPN</b> (umumnya <b>11%</b>). Informasi "Sudah termasuk PPN X%" akan tampil otomatis di halaman keranjang dan checkout pelanggan.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-service-fee"]',
            popover: {
                title: 'Biaya Layanan',
                description:
                    'Nominal dalam Rupiah yang ditambahkan ke total belanja di setiap transaksi sebagai biaya layanan platform. Isi <b>0</b> untuk tidak mengenakan biaya layanan. Centang <b>Hanya untuk pembayaran lewat Midtrans</b> supaya transfer bank manual tidak dikenai biaya. Biaya ini muncul sebagai baris terpisah di rincian harga halaman checkout.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-midtrans"]',
            popover: {
                title: 'Integrasi Midtrans',
                description:
                    'Konfigurasi koneksi ke payment gateway Midtrans Snap:<br>• <b>Merchant ID</b> — ID dari dashboard Midtrans (untuk referensi)<br>• <b>Environment</b> — pilih <b>Sandbox</b> untuk testing atau <b>Production</b> untuk live<br>• <b>Server Key</b> — kunci rahasia (ikon mata untuk tampilkan/sembunyikan)<br>• <b>Client Key</b> — kunci untuk frontend<br>Kunci didapat dari <b>Settings → Access Keys</b> di dashboard Midtrans. Klik <b>"Cek Koneksi Midtrans"</b> setelah menyimpan untuk memverifikasi konfigurasi.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="setelan-payment-methods"]',
            popover: {
                title: 'Metode Pembayaran Aktif',
                description:
                    'Centang metode yang ingin ditampilkan ke pelanggan saat checkout via Midtrans. Dikelompokkan per kategori:<br>• <b>Kartu Kredit/Debit</b><br>• <b>Virtual Account</b> — BCA, BNI, BRI, CIMB, Permata, dll.<br>• <b>E-Wallet & QRIS</b> — GoPay, ShopeePay, QRIS<br>• <b>Minimarket</b> — Indomaret, Alfamart<br>• <b>Paylater</b> — Akulaku, Kredivo<br>Kosongkan semua untuk menampilkan semua metode yang tersedia di akun Midtrans kamu.',
                side: 'left',
            },
        },
    ],
};
