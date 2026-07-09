import type { TourDefinition } from './index';

export const pesananManualTour: TourDefinition = {
    id: 'pesananManual',
    title: 'Buat Pesanan Manual',
    description:
        'Panduan membuat pesanan offline langkah demi langkah: isi data pemesan, pilih produk, atur alamat & ongkir, lalu tentukan metode pembayaran.',
    icon: 'ClipboardList',
    routeName: 'transactions.orders.create',
    category: 'transaksi',
    permission: 'order-page',
    steps: [
        {
            element: '[data-tour="manual-order-steps"]',
            popover: {
                title: 'Form 3-Tahap',
                description:
                    'Pesanan manual dibuat melalui 3 tahap berurutan: <b>① Pemesan & Produk</b>, <b>② Alamat & Pengiriman</b>, <b>③ Pembayaran</b>. Klik tombol tahap yang sudah berwarna hijau (✓) untuk kembali ke tahap sebelumnya. Klik <b>"Lanjut"</b> di bawah untuk maju setelah tiap tahap selesai diisi.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="manual-order-step1-pemesan"]',
            popover: {
                title: 'Tahap 1 — Informasi Pemesan',
                description:
                    '<b>Sales</b>: jika kamu bukan sales, pilih nama sales penanggung jawab (opsional). <br><b>Pelanggan punya akun?</b> Pilih <b>Ya</b> lalu ketik nama/email untuk mencari akun — data nama, HP, email, dan alamat akan terisi otomatis. Pilih <b>Tidak</b> untuk mengisi manual sebagai <b>Guest</b>.<br>Isi <b>Nama Penerima</b>, <b>No. HP</b>, dan <b>Email</b> — wajib diisi sebelum bisa lanjut ke tahap berikutnya.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="manual-order-step1-produk"]',
            popover: {
                title: 'Tahap 1 — Produk',
                description:
                    'Ketik <b>nama produk atau kode SKU</b> di kolom pencarian — hasil autocomplete muncul beserta gambar, varian, stok, harga, dan badge diskon (jika ada). Klik hasil untuk menambahkan ke daftar.<br>Di daftar yang terbentuk: ubah <b>qty</b> langsung di tabel, dan klik ikon <b>tempat sampah</b> untuk menghapus item. Minimal satu produk harus ada sebelum bisa lanjut.',
                side: 'right',
            },
        },
        {
            element: '[data-tour="manual-order-sidebar"]',
            popover: {
                title: 'Ringkasan Pesanan (Sidebar)',
                description:
                    'Panel kanan selalu terlihat di semua tahap. Menampilkan daftar produk yang dipilih beserta qty, <b>subtotal</b> produk, <b>diskon voucher</b> (jika ada), <b>ongkos kirim</b> (setelah dipilih), dan <b>grand total</b>. Semua angka diperbarui otomatis saat kamu mengubah produk, qty, atau ongkir.',
                side: 'left',
            },
        },
        {
            popover: {
                title: 'Tahap 2 — Alamat & Pengiriman',
                description:
                    'Isi alamat tujuan secara bertahap: <b>Provinsi → Kota/Kabupaten → Kecamatan</b> (wajib) → Kelurahan (opsional) → Kode Pos (opsional) → <b>Alamat Lengkap</b> (nama jalan, nomor, RT/RW).<br><br>Setelah kecamatan dipilih, daftar ongkir otomatis di-fetch. Pilih kurir via tab:<br>• <b>Regular / Express / Same Day / Cargo / Instant</b> — kurir pihak ketiga via Shipper<br>• <b>Internal</b> — pengiriman langsung oleh toko (tab ini muncul hanya jika <i>Pengiriman Internal</i> diaktifkan di Setelan → Pengiriman dan area tujuan sesuai cakupan yang dikonfigurasi)<br><br>Jika akun pelanggan dipilih di tahap 1 dan ia punya alamat tersimpan, form ini akan terisi otomatis.',
                side: 'over',
            },
        },
        {
            popover: {
                title: 'Tahap 3 — Pembayaran',
                description:
                    '<b>Voucher</b> (opsional): ketik kode voucher lalu klik <b>"Terapkan"</b> — diskon akan muncul di sidebar.<br><b>Transfer Bank Manual</b>: pilih rekening tujuan dari daftar, lalu upload bukti transfer (opsional). Jika bukti diupload oleh admin → status langsung <b>Lunas</b>; jika oleh sales → status <b>Sedang Ditinjau</b> (menunggu konfirmasi). Jika tidak diupload → status <b>Menunggu Pembayaran</b>.<br><b>Midtrans</b>: pilih metode (VA, GoPay, QRIS, dll.), klik <b>"Buat Pesanan"</b> — link pembayaran Midtrans di-generate otomatis dan bisa dikirim ke pelanggan via WhatsApp/email.<br><b>Catatan</b>: isian opsional untuk admin/sales.',
                side: 'over',
            },
        },
    ],
};
