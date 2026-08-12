<?php

/*
|--------------------------------------------------------------------------
| Pengaturan WhatsApp
|--------------------------------------------------------------------------
| Satu tempat untuk semua titik redirect WhatsApp di frontend. Nilainya
| disimpan di tabel `store_settings` dan diatur lewat Settings → Profil Toko;
| yang di bawah ini hanya dipakai kalau adminnya belum pernah mengisi.
|
| `fields` sekaligus jadi sumber daftar kolom di form admin — labelnya,
| keterangannya, dan variabel apa saja yang boleh dipakai. Menambah konteks
| WhatsApp baru cukup menambah entri di sini, formnya ikut sendiri.
*/

return [

    'number' => '6281280097479',

    'fields' => [

        'wa_msg_default' => [
            'label'    => 'Pesan umum',
            'hint'     => 'Dipakai tombol WhatsApp melayang, menu mobile, halaman Kontak, Beranda, dan Checkout.',
            'rows'     => 2,
            'vars'     => [],
            'default'  => 'Halo Jaya PC, saya ingin bertanya.',
        ],

        'wa_msg_product' => [
            'label'    => 'Tanya produk',
            'hint'     => 'Tombol tanya di halaman detail produk.',
            'rows'     => 3,
            'vars'     => ['produk' => 'Nama produk', 'harga' => 'Harga mulai', 'link' => 'Tautan halaman produk'],
            'default'  => "Halo Jaya PC, saya ingin tanya tentang {produk} ({harga}).\n{link}",
        ],

        'wa_msg_cart_intro' => [
            'label'    => 'Pesan keranjang — pembuka',
            'hint'     => 'Kalimat sebelum daftar belanja. Daftar item, varian, jumlah, harga, dan totalnya dirakit otomatis oleh sistem.',
            'rows'     => 3,
            'vars'     => [],
            'default'  => "Halo Jaya PC Jakarta,\n\nSaya ingin memesan produk berikut dari keranjang belanja saya:",
        ],

        'wa_msg_cart_outro' => [
            'label'    => 'Pesan keranjang — penutup',
            'hint'     => 'Kalimat setelah rincian total.',
            'rows'     => 2,
            'vars'     => [],
            'default'  => 'Mohon diinformasikan ketersediaan stok dan kelanjutan proses pemesanannya. Terima kasih!',
        ],

        'wa_msg_pcbuilder' => [
            'label'    => 'Konsultasi rakit PC',
            'hint'     => 'Tombol konsultasi di halaman PC Builder.',
            'rows'     => 2,
            'vars'     => [],
            'default'  => 'Halo Jaya PC, saya ingin konsultasi rakit PC.',
        ],

        'wa_msg_package' => [
            'label'    => 'Tanya paket PC',
            'hint'     => 'Tombol di halaman Portfolio dan detail paket rakitan.',
            'rows'     => 3,
            'vars'     => ['paket' => 'Nama paket PC'],
            'default'  => 'Halo Jaya PC, saya tertarik dengan paket {paket}. Boleh minta informasinya?',
        ],

        'wa_msg_track' => [
            'label'    => 'Lacak pesanan',
            'hint'     => 'Tombol bantuan di halaman Lacak Pesanan.',
            'rows'     => 2,
            'vars'     => [],
            'default'  => 'Halo Jaya PC, saya ingin tanya tentang pesanan saya.',
        ],
    ],
];
