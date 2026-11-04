<?php

namespace App\Support;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Token bucket di atas cache: ember berisi $capacity token, terisi 1 token tiap $refillSeconds.
 * Lonjakan singkat boleh selama ember belum kosong, pemakaian terus-menerus tertahan di laju isi ulang.
 * Tanpa entri cache = ember penuh.
 */
final class TokenBucket
{
    /** Detik sampai 1 token tersedia (0 = ada). Tidak mengubah ember. */
    public static function wait(string $key, int $capacity, float $refillSeconds): float
    {
        return max(0, 1 - self::level($key, $capacity, $refillSeconds)) * $refillSeconds;
    }

    /**
     * Ambil 1 token. Return detik tunggu, 0 berarti token berhasil diambil.
     * $force: tetap kurangi walau ember kosong (dipakai untuk mencatat login gagal).
     */
    public static function take(string $key, int $capacity, float $refillSeconds, bool $force = false): float
    {
        try {
            // Lock supaya dua request bersamaan tidak saling menimpa sisa token.
            return Cache::lock($key.':lock', 5)->block(3, function () use ($key, $capacity, $refillSeconds, $force) {
                $tokens = self::level($key, $capacity, $refillSeconds);
                if ($tokens < 1 && ! $force) {
                    return (1 - $tokens) * $refillSeconds;
                }

                $tokens = max(0, $tokens - 1);
                // Entri kedaluwarsa tepat saat ember penuh lagi, jadi tidak menumpuk di cache.
                Cache::put($key, ['tokens' => $tokens, 'at' => self::now()], (int) ceil(($capacity - $tokens) * $refillSeconds) + 1);

                return 0;
            });
        } catch (LockTimeoutException) {
            return 0; // ponytail: lock macet = request diloloskan, lebih baik daripada error 500
        }
    }

    private static function level(string $key, int $capacity, float $refillSeconds): float
    {
        $state = Cache::get($key);
        if (! $state) return $capacity;

        return min($capacity, $state['tokens'] + (self::now() - $state['at']) / $refillSeconds);
    }

    private static function now(): float
    {
        return now()->getTimestampMs() / 1000; // ikut Carbon, jadi bisa di-travel di tes
    }
}
