<?php

namespace App\Support;

/**
 * Pemecah kata pencarian, dipakai bersama semua fitur pencarian.
 *
 * Mencocokkan `LIKE %{seluruh input}%` menuntut kata-katanya berdampingan
 * persis — "monitor 27" tidak menemukan `Monitor MSI ... WQHD 27" Inch`.
 * Dengan memecahnya jadi kata, pemanggil bisa mewajibkan **setiap** kata cocok
 * (AND) sambil membebaskan di kolom mana kata itu cocok (OR).
 *
 * Kelas ini sengaja hanya mengurus pemecahan + escaping; bentuk query-nya
 * diserahkan ke pemanggil karena tiap fitur punya kolom yang berbeda.
 */
class SearchTerms
{
    /** Kata yang diproses; sisanya diabaikan agar query tetap murah. */
    public const MAX_TERMS = 6;

    /**
     * Pecah input jadi kata yang sudah aman dipakai di klausa LIKE.
     *
     * @return string[] kata tanpa wildcard; pemanggil yang menambahkan `%`
     */
    public static function split(?string $search): array
    {
        $search = trim((string) $search);
        if ($search === '') {
            return [];
        }

        $words = array_filter(preg_split('/\s+/', $search) ?: []);

        return array_slice(
            // % dan _ adalah wildcard LIKE. Tanpa di-escape, mengetik "50%"
            // berubah jadi pola tangkap-semua.
            array_map(fn (string $w) => addcslashes($w, '%_\\'), $words),
            0,
            self::MAX_TERMS
        );
    }
}
