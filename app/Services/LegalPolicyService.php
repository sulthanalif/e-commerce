<?php

namespace App\Services;

use App\Models\LegalPolicy;
use Illuminate\Database\Eloquent\Collection;

class LegalPolicyService
{
    public const ORDERED_KEYS = ['warranty', 'return', 'privacy', 'terms'];

    public function getAll(): Collection
    {
        $this->ensureDefaultsExist();

        $policies = LegalPolicy::all();

        // Urutkan berdasarkan ORDERED_KEYS
        return $policies->sortBy(function ($policy) {
            $idx = array_search($policy->key, self::ORDERED_KEYS, true);
            return $idx === false ? 999 : $idx;
        })->values();
    }

    public function findByKey(string $key): ?LegalPolicy
    {
        return LegalPolicy::where('key', $key)->first();
    }

    public function findBySlug(string $slug): ?LegalPolicy
    {
        return LegalPolicy::where('slug', $slug)->first();
    }

    public function update(LegalPolicy $policy, array $data): LegalPolicy
    {
        $data['last_updated_at'] = $data['last_updated_at'] ?? now()->toDateString();
        $policy->update($data);
        return $policy;
    }

    public function ensureDefaultsExist(): void
    {
        if (LegalPolicy::count() >= 4) {
            return;
        }

        $defaults = self::getDefaultPoliciesData();

        foreach ($defaults as $item) {
            LegalPolicy::firstOrCreate(
                ['key' => $item['key']],
                $item
            );
        }
    }

    public static function getDefaultPoliciesData(): array
    {
        $today = now()->toDateString();

        return [
            [
                'key'              => 'warranty',
                'title'            => 'Kebijakan Garansi & Purna Jual',
                'slug'             => 'kebijakan-garansi',
                'summary'          => 'Panduan resmi mengenai cakupan garansi komponen distributor resmi, garansi perakitan PC dari Jaya PC Jakarta, dan tata cara klaim yang cepat dan aman.',
                'content'          => '<h2>1. Cakupan Garansi Produk</h2><p>Semua produk komponen komputer, periferal, dan aksesoris yang dibeli di Jaya PC Jakarta adalah <strong>100% produk original bergaransi resmi dari distributor Indonesia</strong>. Jangka waktu garansi mengikuti standar dari masing-masing prinsipal/distributor resmi (umumnya 1 hingga 5 tahun, atau garansi terbatas seumur hidup/lifetime untuk kategori memori RAM tertentu).</p><h2>2. Garansi Perakitan Jaya PC</h2><p>Khusus pembelian paket PC Rakitan (baik via PC Builder maupun Paket Siap Pakai):</p><ul><li><strong>Garansi Bebas Biaya Jasa Servis:</strong> Kami memberikan jaminan bebas biaya servis perakitan dan pengecekan teknis jika terjadi kendala pada unit PC rakitan.</li><li><strong>Bantuan Klaim Distributor:</strong> Jika ada komponen yang mengalami kendala hardware dalam masa garansi, tim teknisi kami siap membantu proses klaim ke service center distributor resmi.</li></ul><h2>3. Syarat dan Ketentuan Klaim Garansi</h2><p>Untuk mengajukan klaim garansi, pembeli wajib memenuhi ketentuan berikut:</p><ul><li>Menyertakan nomor pesanan/invoice pembelian resmi dari Jaya PC.</li><li>Stiker garansi, segel toko, dan segel distributor pada unit/komponen masih dalam kondisi utuh dan tidak rusak/sobek.</li><li>Nomor seri (Serial Number/SN) pada fisik barang harus terbaca jelas dan cocok dengan data invoice serta dus kemasan.</li><li>Kelengkapan unit wajib disertakan utuh (dus, buku panduan, kartu garansi, dan kelengkapan bawaan pabrik).</li></ul><h2>4. Hal-Hal yang Membatalkan Garansi (Void Warranty)</h2><p>Garansi tidak berlaku apabila kerusakan disebabkan oleh:</p><ul><li>Kerusakan fisik akibat kelalaian pemakaian (terjatuh, retak, soket pin bengkok/patah, pcb terbakar, atau terkena cairan/korosi).</li><li>Kerusakan akibat lonjakan arus listrik (surge), korsleting instalasi listrik rumah, atau sambaran petir. Disarankan selalu memakai stopkontak berkualitas atau UPS.</li><li>Kerusakan akibat modifikasi perangkat keras (hardware modding) atau modifikasi BIOS/firmware yang tidak resmi dari pabrik.</li><li>Unit yang telah dibongkar atau diperbaiki oleh pihak ketiga di luar teknisi resmi Jaya PC atau distributor.</li></ul><h2>5. Prosedur Pengajuan Klaim</h2><ol><li>Hubungi Customer Care Jaya PC via WhatsApp atau menu Bantuan dengan menyertakan nomor pesanan dan video kendala.</li><li>Tim teknis kami akan memberikan panduan awal (troubleshooting) untuk memastikan sumber kendala.</li><li>Jika kendala hardware terkonfirmasi, barang dapat dibawa langsung ke toko fisik kami di Jakarta atau dikirimkan via jasa kurir logistik terdaftar dengan kemasan aman.</li></ol>',
                'meta_title'       => 'Kebijakan Garansi Resmi & Purna Jual | Jaya PC Jakarta',
                'meta_description' => 'Pelajari ketentuan garansi resmi distributor dan jaminan garansi perakitan PC di Jaya PC Jakarta.',
                'is_active'        => true,
                'last_updated_at'  => $today,
            ],
            [
                'key'              => 'return',
                'title'            => 'Kebijakan Retur & Pengembalian Dana',
                'slug'             => 'kebijakan-retur',
                'summary'          => 'Ketentuan penukaran barang baru dalam masa 7 hari kalender untuk kendala cacat pabrik (Dead on Arrival) dan syarat pengembalian dana transaksi.',
                'content'          => '<h2>1. Garansi Retur 7 Hari (Tukar Baru)</h2><p>Kami memberikan garansi penukaran unit baru dalam jangka waktu <strong>7 (tujuh) hari kalender</strong> terhitung sejak paket pesanan dinyatakan diterima oleh kurir logistik (berdasarkan status tracking resmi).</p><h2>2. Kriteria Barang yang Dapat Diretur</h2><ul><li><strong>Cacat Produksi / Dead on Arrival (DoA):</strong> Produk tidak berfungsi sebagaimana mestinya saat pertama kali digunakan dan bukan akibat kesalahan pemasangan atau fisik.</li><li><strong>Salah Kirim:</strong> Barang yang diterima tidak sesuai dengan pesanan (beda tipe, spesifikasi, atau varian).</li><li><strong>Kerusakan Akibat Pengiriman:</strong> Paket wajib diasuransikan, dan terdapat bukti video unboxing lengkap tanpa jeda (cut).</li></ul><h2>3. Ketentuan Wajib Video Unboxing</h2><p>Demi kenyamanan bersama, pembeli <strong>wajib merekam video unboxing</strong> saat membuka paket pertama kali dengan ketentuan:</p><ul><li>Video dimulai sebelum segel paket lakban toko/resi ekspedisi dibuka.</li><li>Sorot resi pengiriman dengan jelas dan rekam kondisi paket dari seluruh sisi.</li><li>Tunjukkan proses pengecekan fisik barang dan kelengkapan isi dus secara kontinu tanpa editan/cut.</li><li>Klaim kerusakan fisik atau kekurangan barang tanpa bukti video unboxing yang valid tidak dapat kami proses.</li></ul><h2>4. Solusi Retur & Refund</h2><p>Apabila retur disetujui setelah diverifikasi teknisi:</p><ul><li><strong>Tukar Unit:</strong> Kami akan mengirimkan unit pengganti yang sama. Jika stok habis, pembeli dapat memilih produk setara atau melakukan upgrade dengan membayar selisih harga.</li><li><strong>Pengembalian Dana (Refund):</strong> Refund dana dilakukan ke metode pembayaran awal atau transfer bank resmi dalam waktu 1–3 hari kerja setelah unit kami terima kembali dan lolos inspeksi.</li></ul>',
                'meta_title'       => 'Kebijakan Retur & Refund 7 Hari | Jaya PC Jakarta',
                'meta_description' => 'Ketentuan retur produk komputer, penukaran unit cacat pabrik 7 hari, dan alur pengembalian dana di Jaya PC Jakarta.',
                'is_active'        => true,
                'last_updated_at'  => $today,
            ],
            [
                'key'              => 'privacy',
                'title'            => 'Kebijakan Privasi Pelanggan',
                'slug'             => 'kebijakan-privasi',
                'summary'          => 'Penjelasan transparan tentang bagaimana data pribadi Anda dikumpulkan, dilindungi, dan dikelola selama berbelanja di Jaya PC Jakarta.',
                'content'          => '<h2>1. Pengumpulan Informasi Pribadi</h2><p>Jaya PC Jakarta mengumpulkan informasi identitas yang Anda berikan secara sukarela saat mendaftar akun, melakukan checkout pesanan, atau menghubungi layanan pelanggan kami, meliputi:</p><ul><li>Nama lengkap, alamat penagihan, dan alamat tujuan pengiriman.</li><li>Nomor telepon / WhatsApp dan alamat email aktif.</li><li>Data riwayat transaksi pesanan dan ulasan produk yang Anda berikan.</li></ul><h2>2. Penggunaan Informasi</h2><p>Informasi yang kami himpun digunakan untuk tujuan operasional berikut:</p><ul><li>Memproses verifikasi transaksi, pembayaran, dan pencetakan label kirim.</li><li>Menyampaikan data pengiriman ke pihak mitra logistik (Shipper & kurir resmi rekanan).</li><li>Mengirimkan notifikasi status pemesanan, nomor resi, dan komunikasi purna jual.</li><li>Mencegah aktivitas mencurigakan atau penipuan transaksi.</li></ul><h2>3. Keamanan Transaksi & Data Finansial</h2><p>Keamanan transaksi Anda adalah prioritas utama kami:</p><ul><li>Kami <strong>tidak pernah menyimpan data sensitif kartu kredit atau kata sandi perbankan Anda</strong>. Seluruh proses pembayaran online diproses melalui payment gateway berlisensi Bank Indonesia (Midtrans) dengan standar enkripsi PCI-DSS tingkat industri.</li><li>Website kami beroperasi penuh di bawah protokol enkripsi Secure Socket Layer (SSL/TLS).</li></ul><h2>4. Penggunaan Cookie</h2><p>Kami menggunakan cookie sesi browser untuk menyimpan keranjang belanja, sesi login Anda, dan preferensi navigasi agar Anda mendapatkan pengalaman berbelanja yang lancar.</p><h2>5. Hak Anda atas Data Pribadi</h2><p>Anda berhak melihat, memperbarui profil, mengubah alamat tersimpan, atau meminta penghapusan akun melalui dashboard akun atau menghubungi tim kami.</p>',
                'meta_title'       => 'Kebijakan Privasi & Perlindungan Data | Jaya PC Jakarta',
                'meta_description' => 'Kebijakan privasi pelanggan Jaya PC Jakarta. Kami menjamin keamanan data dan transaksi Anda dengan standar industri.',
                'is_active'        => true,
                'last_updated_at'  => $today,
            ],
            [
                'key'              => 'terms',
                'title'            => 'Syarat & Ketentuan Layanan',
                'slug'             => 'syarat-ketentuan',
                'summary'          => 'Ketentuan dan aturan penggunaan platform e-commerce Jaya PC Jakarta, transaksi belanja, pengiriman, dan batasan tanggung jawab.',
                'content'          => '<h2>1. Ketentuan Umum Akun & Pemesanan</h2><p>Dengan mengakses atau melakukan pemesanan di situs Jaya PC Jakarta, Anda menyetujui untuk terikat dengan Syarat & Ketentuan ini:</p><ul><li>Pembeli bertanggung jawab menjaga kerahasiaan kata sandi dan keamanan akun masing-masing.</li><li>Informasi penerima, nomor kontak, dan alamat pengiriman wajib diisi dengan lengkap dan akurat agar pengiriman berjalan lancar.</li><li>Pesanan yang telah dibuat akan diproses setelah pembayaran berhasil diverifikasi oleh sistem.</li></ul><h2>2. Harga & Ketersediaan Stok</h2><ul><li>Harga yang tertera pada produk adalah harga resmi dalam mata uang Rupiah (IDR). Kami berhak memperbarui harga sewaktu-waktu sesuai fluktuasi pasar komponen PC.</li><li>Kami berupaya menjaga akurasi stok secara realtime. Namun apabila terjadi selisih stok fisik yang tidak terduga, kami akan segera mengabari Anda untuk opsi penggantian produk atau pembatalan pesanan dengan pengembalian dana penuh.</li></ul><h2>3. Pengiriman & Risiko Logistik</h2><ul><li>Pengiriman dilakukan menggunakan mitra kurir resmi melalui integrasi platform Shipper atau layanan Antar Toko (khusus area yang didukung).</li><li>Setiap pesanan dianjurkan menggunakan asuransi pengiriman demi melindungi barang berharga Anda dari risiko hilang atau rusak selama transit.</li><li>Keterlambatan pengiriman yang diakibatkan oleh faktor cuaca ekstrem, bencana alam (force majeure), atau kendala operasional pihak ekspedisi berada di luar kendali langsung Jaya PC, namun tim kami akan senantiasa proaktif membantu eskalasi kendala ke ekspedisi bersangkutan.</li></ul><h2>4. Pembatalan Pesanan</h2><p>Pesanan yang telah memasuki status <em>Diproses</em> atau <em>Dikirim</em> tidak dapat dibatalkan secara sepihak. Pembatalan hanya dapat diproses apabila disetujui kedua belah pihak sebelum barang dikemas/diberangkatkan.</p>',
                'meta_title'       => 'Syarat & Ketentuan Belanja | Jaya PC Jakarta',
                'meta_description' => 'Syarat dan ketentuan resmi pemesanan produk komputer dan PC rakitan di Jaya PC Jakarta.',
                'is_active'        => true,
                'last_updated_at'  => $today,
            ],
        ];
    }
}
