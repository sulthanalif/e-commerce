<?php

namespace Database\Seeders;

use App\Models\AffiliateSection;
use Illuminate\Database\Seeder;

class AffiliateSectionSeeder extends Seeder
{
    public function run(): void
    {
        AffiliateSection::updateOrCreate([], [
            'hero_title'    => 'Bergabung & Raih Komisi Bersama Jaya PC',
            'hero_subtitle' => 'Jadilah mitra affiliate Jaya PC dan dapatkan komisi menarik setiap kali teman atau followersmu membeli produk melalui link referralmu. Gratis, mudah, dan menguntungkan!',
            'cta_text'      => 'Daftar Affiliate Sekarang',
            'is_active'     => true,

            'benefits' => [
                [
                    'icon'        => 'fa-solid fa-percent',
                    'title'       => 'Komisi Kompetitif',
                    'description' => 'Dapatkan persentase komisi dari setiap transaksi yang berhasil melalui link referralmu.',
                ],
                [
                    'icon'        => 'fa-solid fa-link',
                    'title'       => 'Link Referral Unik',
                    'description' => 'Satu link khusus milikmu yang bisa dibagikan di mana saja — media sosial, blog, YouTube, atau grup chat.',
                ],
                [
                    'icon'        => 'fa-solid fa-chart-line',
                    'title'       => 'Dashboard Real-time',
                    'description' => 'Pantau komisi, klik referral, dan riwayat penarikan kapan saja melalui dashboard affiliatemu.',
                ],
                [
                    'icon'        => 'fa-solid fa-money-bill-transfer',
                    'title'       => 'Pencairan Mudah',
                    'description' => 'Ajukan penarikan komisi ke rekening bankmu dengan proses cepat dan transparan.',
                ],
                [
                    'icon'        => 'fa-solid fa-boxes-stacked',
                    'title'       => 'Produk Lengkap',
                    'description' => 'Promosikan ribuan produk PC, laptop, komponen, dan aksesoris gaming berkualitas dari Jaya PC.',
                ],
                [
                    'icon'        => 'fa-solid fa-headset',
                    'title'       => 'Dukungan Penuh',
                    'description' => 'Tim kami siap membantu affiliatemu berkembang dengan materi promosi dan panduan eksklusif.',
                ],
            ],

            'how_to_register' => [
                [
                    'step'        => 1,
                    'title'       => 'Buat Akun / Login',
                    'description' => 'Daftarkan dirimu atau login ke akun Jaya PC yang sudah ada. Pendaftaran akun gratis dan hanya butuh beberapa menit.',
                ],
                [
                    'step'        => 2,
                    'title'       => 'Isi Formulir Affiliate',
                    'description' => 'Klik tombol "Daftar Affiliate" dan isi formulir pendaftaran. Ceritakan cara kamu akan mempromosikan produk Jaya PC.',
                ],
                [
                    'step'        => 3,
                    'title'       => 'Tunggu Persetujuan',
                    'description' => 'Tim kami akan mereview permohonanmu dalam 1–3 hari kerja. Kamu akan mendapat notifikasi via email.',
                ],
                [
                    'step'        => 4,
                    'title'       => 'Dapatkan Link Referral',
                    'description' => 'Setelah disetujui, kamu langsung mendapatkan link referral unik dan bisa mulai berpromosi untuk meraih komisi.',
                ],
            ],

            'how_commission_works' => [
                [
                    'step'        => 1,
                    'title'       => 'Bagikan Link Referralmu',
                    'description' => 'Salin link referral dari dashboard dan bagikan di media sosial, blog, forum, atau ke teman-temanmu.',
                ],
                [
                    'step'        => 2,
                    'title'       => 'Pengunjung Klik & Belanja',
                    'description' => 'Saat seseorang mengklik linkmu dan menyelesaikan pembelian di Jaya PC, sistem mencatat referral tersebut ke akunmu.',
                ],
                [
                    'step'        => 3,
                    'title'       => 'Komisi Dihitung Otomatis',
                    'description' => 'Setelah order selesai (status Completed), komisi dihitung otomatis berdasarkan total order dan persentase yang berlaku.',
                ],
                [
                    'step'        => 4,
                    'title'       => 'Komisi Masuk ke Saldo',
                    'description' => 'Komisi yang sudah disetujui admin langsung masuk ke saldo affiliatemu dan siap untuk dicairkan.',
                ],
            ],

            'how_to_withdraw' => [
                [
                    'step'        => 1,
                    'title'       => 'Pastikan Saldo Mencukupi',
                    'description' => 'Cek saldo komisi tersedia di dashboard affiliatemu. Minimum penarikan berlaku sesuai ketentuan program.',
                ],
                [
                    'step'        => 2,
                    'title'       => 'Lengkapi Info Rekening Bank',
                    'description' => 'Pastikan informasi rekening bankmu sudah terisi di profil affiliate (nama bank, nomor rekening, nama pemilik).',
                ],
                [
                    'step'        => 3,
                    'title'       => 'Ajukan Penarikan',
                    'description' => 'Buka menu Penarikan di dashboard, masukkan nominal yang ingin dicairkan, lalu kirim permintaan.',
                ],
                [
                    'step'        => 4,
                    'title'       => 'Dana Dikirim ke Rekeningmu',
                    'description' => 'Tim Jaya PC akan memproses pencairan dan mentransfer dana ke rekeningmu. Kamu akan mendapat konfirmasi setelah transfer dilakukan.',
                ],
            ],

            'clipper_section' => [
                'title'       => 'Hasilkan Lebih dengan Jadi Clipper',
                'subtitle'    => 'Program Clipper Jaya PC',
                'description' => 'Sebagai affiliate, kamu bisa mendaftar sebagai Clipper — buat konten YouTube tentang produk Jaya PC dan dapatkan bayaran per 1.000 views. Satu akun, dua sumber penghasilan!',
                'how_it_works' => [
                    [
                        'step'        => 1,
                        'icon'        => 'fa-solid fa-video',
                        'title'       => 'Buat Konten YouTube',
                        'description' => 'Buat video review, unboxing, atau tutorial produk Jaya PC di channel YouTube-mu.',
                    ],
                    [
                        'step'        => 2,
                        'icon'        => 'fa-solid fa-link',
                        'title'       => 'Submit Link Video',
                        'description' => 'Setelah video tayang, submit link YouTube melalui menu Clipper di dashboard affiliate.',
                    ],
                    [
                        'step'        => 3,
                        'icon'        => 'fa-solid fa-eye',
                        'title'       => 'Views Dihitung Otomatis',
                        'description' => 'Sistem mengambil data views dari YouTube secara otomatis. Minimal 1.000 views untuk mendapat bayaran.',
                    ],
                    [
                        'step'        => 4,
                        'icon'        => 'fa-solid fa-money-bill-wave',
                        'title'       => 'Dapat Bayaran per 1.000 Views',
                        'description' => 'Setiap 1.000 views yang terverifikasi menghasilkan pendapatan yang langsung masuk ke saldo affiliatemu.',
                    ],
                ],
                'cta_text' => 'Daftar Affiliate & Mulai Clip',
            ],

            'faq' => [
                [
                    'question' => 'Berapa persen komisi yang saya dapatkan?',
                    'answer'   => 'Persentase komisi ditentukan oleh admin dan bisa berubah sewaktu-waktu. Kamu bisa cek tarif komisi terkini di halaman Setelan pada dashboard affiliatemu.',
                ],
                [
                    'question' => 'Apakah ada biaya untuk bergabung sebagai affiliate?',
                    'answer'   => 'Tidak ada biaya sama sekali. Mendaftar dan bergabung sebagai affiliate Jaya PC sepenuhnya gratis.',
                ],
                [
                    'question' => 'Berapa lama cookie referral berlaku?',
                    'answer'   => 'Cookie referral berlaku sesuai konfigurasi program (default 30 hari). Artinya jika seseorang mengklik linkmu dan belanja dalam periode tersebut, komisi tetap tercatat untukmu.',
                ],
                [
                    'question' => 'Kapan komisi bisa saya cairkan?',
                    'answer'   => 'Komisi bisa dicairkan setelah mencapai minimum penarikan yang berlaku dan sudah disetujui admin. Proses transfer biasanya 1–3 hari kerja.',
                ],
                [
                    'question' => 'Apakah saya bisa mendapatkan komisi dari pembelian saya sendiri?',
                    'answer'   => 'Tidak. Sistem secara otomatis mendeteksi dan mencegah self-referral untuk menjaga keadilan program.',
                ],
                [
                    'question' => 'Produk apa saja yang bisa dipromosikan?',
                    'answer'   => 'Semua produk yang tersedia di toko Jaya PC — mulai dari PC gaming, laptop, komponen (prosesor, GPU, RAM, SSD), hingga aksesoris dan periferal.',
                ],
            ],
        ]);
    }
}
