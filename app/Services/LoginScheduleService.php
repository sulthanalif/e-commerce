<?php

namespace App\Services;

use App\Models\StoreSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Jadwal jam kerja login untuk akun staff, diatur super admin.
 *
 * Sasarannya: (anggota role terpilih − akun dikecualikan) + akun tambahan.
 * Super admin selalu di luar jangkauan supaya tidak bisa mengunci dirinya sendiri.
 */
class LoginScheduleService
{
    public const CACHE_KEY = 'login_schedule';

    public const SETTING_KEY = 'login_schedule';

    /** Menit sebelum jendela tutup, saat banner hitung-mundur mulai tampil. */
    public const WARN_MINUTES = 10;

    /** Role yang tidak boleh dijadwalkan: pelanggan, affiliate, dan super admin sendiri. */
    public const UNSCHEDULABLE_ROLES = ['user', 'affiliate', 'superadmin'];

    public const DEFAULTS = [
        'is_active'         => false,
        'start_time'        => '08:00',
        'end_time'          => '17:00',
        'days'              => [1, 2, 3, 4, 5],
        'roles'             => [],
        'excluded_user_ids' => [],
        'included_user_ids' => [],
    ];

    /**
     * Middleware ini jalan di tiap request, jadi hasilnya di-cache — bukan query per request.
     * Dibersihkan di save().
     */
    public function config(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $raw = json_decode((string) StoreSetting::get(self::SETTING_KEY, ''), true);

            return is_array($raw) ? array_merge(self::DEFAULTS, $raw) : self::DEFAULTS;
        });
    }

    public function save(array $data): void
    {
        $data = array_merge(self::DEFAULTS, $data);

        // Centang di form masuk sesuai urutan klik — disimpan urut Senin→Minggu
        // supaya tidak perlu diurutkan lagi tiap kali dibaca.
        $days = array_map('intval', $data['days']);
        sort($days);
        $data['days'] = array_values(array_unique($days));

        StoreSetting::set(self::SETTING_KEY, json_encode($data));
        Cache::forget(self::CACHE_KEY);
    }

    /** Apakah aturan ini menyasar user tersebut — terlepas dari jam sekarang. */
    public function appliesTo(User $user): bool
    {
        $config = $this->config();

        if (! $config['is_active'] || $user->hasRole('superadmin')) {
            return false;
        }

        if (in_array($user->id, $config['excluded_user_ids'], true)) {
            return false;
        }

        return $user->hasAnyRole($config['roles'])
            || in_array($user->id, $config['included_user_ids'], true);
    }

    /** Apakah jam & hari saat ini masih di dalam jendela yang diizinkan. */
    public function allowsNow(?Carbon $at = null): bool
    {
        $config = $this->config();
        $at     = $at ?? now();

        if (! in_array((int) $at->isoWeekday(), array_map('intval', $config['days']), true)) {
            return false;
        }

        return $at->between(
            $this->timeToday($config['start_time'], $at),
            $this->timeToday($config['end_time'], $at),
        );
    }

    public function blocks(User $user): bool
    {
        return $this->appliesTo($user) && ! $this->allowsNow();
    }

    /**
     * Kapan jendela hari ini tutup — dipakai banner hitung-mundur.
     * null kalau aturannya tidak menyasar user ini atau jendelanya sedang tutup.
     */
    public function windowEndsAt(User $user): ?Carbon
    {
        if (! $this->appliesTo($user) || ! $this->allowsNow()) {
            return null;
        }

        return $this->timeToday($this->config()['end_time']);
    }

    /** Pesan penolakan, dipakai pipeline login maupun middleware. */
    public function denialMessage(): string
    {
        $config = $this->config();

        return sprintf(
            'Akun ini hanya bisa login pada %s, jam %s–%s.',
            $this->dayLabels($config['days']),
            $config['start_time'],
            $config['end_time'],
        );
    }

    private function timeToday(string $time, ?Carbon $at = null): Carbon
    {
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');

        return ($at ? $at->copy() : now())->setTime((int) $hour, (int) $minute, 0);
    }

    /** Diurutkan di sini juga, supaya data lama yang tersimpan tidak urut tetap tampil benar. */
    private function dayLabels(array $days): string
    {
        $names = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

        $sorted = array_map('intval', $days);
        sort($sorted);

        $labels = array_values(array_filter(array_map(fn ($d) => $names[$d] ?? '', $sorted)));

        return $labels ? implode(', ', $labels) : 'hari yang belum ditentukan';
    }
}
