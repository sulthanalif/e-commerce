import type { TourDefinition } from './index';

export const setelanChatAiTour: TourDefinition = {
    id: 'setelanChatAi',
    title: 'Setelan — Chat AI',
    description:
        'Konfigurasi asisten AI untuk panel admin: pilih provider, atur API key, dan tentukan izin akses per role.',
    icon: 'Bot',
    routeName: 'admin-settings.chat-ai.index',
    category: 'setelan',
    permission: 'chat-ai-setting',
    steps: [
        {
            element: '[data-tour="chat-ai-provider"]',
            popover: {
                title: 'Konfigurasi Provider AI',
                description:
                    '<b>Toggle "Aktifkan Chat AI"</b> (pojok kanan atas kartu) — hidupkan untuk menampilkan tombol AI di panel admin.<br><br>• <b>Provider</b> — pilih layanan AI yang digunakan: <i>Google Gemini</i>, <i>OpenAI (ChatGPT)</i>, atau <i>Claude (Anthropic)</i>. Setiap provider memiliki pilihan model yang berbeda<br>• <b>Model</b> — pilih versi model; model bertanda <i>"Recommended"</i> adalah pilihan terbaik untuk keseimbangan kecepatan dan akurasi<br>• <b>API Key</b> — masukkan key dari dashboard provider. Jika key sudah tersimpan, kosongkan field ini untuk mempertahankan key lama. Klik ikon mata untuk menampilkan/menyembunyikan key<br>• <b>Temperature</b> — geser slider untuk mengatur gaya respons: <b>0.0</b> = lebih presisi & konsisten, <b>1.0</b> = lebih kreatif & bervariasi. Nilai <b>0.7</b> direkomendasikan untuk penggunaan umum<br>• <b>Test Koneksi</b> — klik tombol ini setelah mengisi API key untuk memverifikasi koneksi ke provider sebelum menyimpan',
                side: 'right',
            },
        },
        {
            element: '[data-tour="chat-ai-permissions"]',
            popover: {
                title: 'Akses & Izin per Role',
                description:
                    'Atur siapa yang boleh menggunakan Chat AI dan kemampuan apa saja yang diizinkan per role.<br><br>• <b>Kolom "Aktif"</b> — toggle untuk mengaktifkan/menonaktifkan AI bagi role tersebut. Jika dimatikan, semua izin lainnya otomatis dinonaktifkan<br>• <b>Baca</b> — izin membaca dan bertanya seputar data toko<br>• <b>Analisis</b> — izin meminta AI menganalisis data (laporan, tren, perbandingan)<br>• <b>Tambah / Edit / Hapus</b> — izin meminta AI melakukan aksi perubahan data melalui chat<br><br><b>Catatan penting:</b> izin AI di sini berlaku <i>di atas</i> izin Hak Akses yang sudah ada. Jika role tidak punya akses ke halaman Produk, AI juga tidak dapat mengakses data produk untuk role tersebut meskipun izin "Baca" dicentang.<br><br>Klik <b>"Simpan Pengaturan"</b> di bawah untuk menerapkan semua perubahan.',
                side: 'left',
            },
        },
    ],
};
