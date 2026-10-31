<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PointCheckin;
use App\Models\PointRedemption;
use App\Models\PointReward;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\UserPoint;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan poin diatur admin di Setelan → Promo & Poin (Settings/PromoController).
 */
class PointService
{
    public const DEFAULT_RUPIAH_PER_POINT = 1000;
    public const DEFAULT_PROMO_MULTIPLIER = 10;
    public const DEFAULT_PAYDAY_FROM      = 25;
    public const DEFAULT_CHECKIN_POINTS   = 5;
    public const DEFAULT_CHECKIN_BONUS    = 20;
    public const CHECKIN_CYCLE            = 7; // hari ke-8 kembali memakai poin hari 1
    public const DEFAULT_ROLES            = ['user'];

    /**
     * Berikan poin saat order selesai. Hanya untuk member (punya user_id).
     * Idempoten: jika poin untuk order ini sudah pernah diberikan, lewati.
     */
    public function awardForCompletedOrder(Order $order): ?UserPoint
    {
        if (! $order->user_id || ! $this->eligible($order->user)) {
            return null; // guest dan role di luar point_roles tidak dapat poin
        }

        // Cegah double-award
        $already = UserPoint::where('order_id', $order->id)
            ->where('type', 'earn')
            ->exists();
        if ($already) {
            return null;
        }

        $rate = max(1, (int) StoreSetting::get('point_rupiah_per_point', self::DEFAULT_RUPIAH_PER_POINT));

        // Default subtotal setelah diskon voucher: ongkir & biaya layanan tidak menghasilkan poin.
        $base = StoreSetting::get('point_base', 'subtotal') === 'grand_total'
            ? (float) $order->grand_total
            : max(0, (float) $order->total_product_price - (float) $order->voucher_discount);

        // Tanggal promo mengikuti tanggal order dibuat, bukan tanggal selesai.
        $promo      = $this->promoLabel($order->created_at ?? now());
        $multiplier = $promo
            ? max(1, (int) StoreSetting::get('point_promo_multiplier', self::DEFAULT_PROMO_MULTIPLIER))
            : 1;

        $points = (int) floor($base / $rate) * $multiplier;
        if ($points <= 0) {
            return null;
        }

        return UserPoint::create([
            'user_id'  => $order->user_id,
            'order_id' => $order->id,
            'points'   => $points,
            'type'     => 'earn',
            'note'     => "Poin dari pesanan {$order->order_number}"
                . ($promo ? " (promo {$multiplier}x {$promo})" : ''),
        ]);
    }

    /** Nama promo yang berlaku di tanggal ini, atau null. Periode khusus, tanggal kembar, dan gajian tidak ditumpuk. */
    public function promoLabel(CarbonInterface $date): ?string
    {
        // Periode khusus default mati, beda dengan dua promo lain yang default nyala.
        if (filter_var(StoreSetting::get('point_promo_custom', '0'), FILTER_VALIDATE_BOOLEAN)) {
            $day  = $date->toDateString();
            $from = StoreSetting::get('point_promo_custom_from');
            $to   = StoreSetting::get('point_promo_custom_to');
            if ($from && $to && $day >= $from && $day <= $to) {
                return 'periode khusus';
            }
        }

        if ($this->enabled('point_promo_twin_date') && $date->day === $date->month) {
            return 'tanggal kembar';
        }

        $paydayFrom = (int) StoreSetting::get('point_promo_payday_from', self::DEFAULT_PAYDAY_FROM);
        if ($this->enabled('point_promo_payday') && $date->day >= $paydayFrom) {
            return 'gajian';
        }

        return null;
    }

    public function balance(string $userId): int
    {
        return (int) UserPoint::where('user_id', $userId)->sum('points');
    }

    /**
     * Tukar poin dengan hadiah. Baris user dikunci supaya dua klik bersamaan
     * tidak bisa memakai saldo yang sama dua kali.
     */
    public function redeem(User $user, PointReward $reward): PointRedemption
    {
        return DB::transaction(function () use ($user, $reward) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $reward = PointReward::whereKey($reward->id)->lockForUpdate()->firstOrFail();

            if (! $reward->is_active) {
                throw ValidationException::withMessages(['reward' => 'Hadiah ini sudah tidak tersedia.']);
            }
            if ($reward->stock !== null && $reward->stock < 1) {
                throw ValidationException::withMessages(['reward' => 'Stok hadiah ini habis.']);
            }
            if ($this->balance($user->id) < $reward->points_cost) {
                throw ValidationException::withMessages(['reward' => 'Poin kamu belum cukup untuk hadiah ini.']);
            }

            if ($reward->stock !== null) {
                $reward->decrement('stock');
            }

            UserPoint::create([
                'user_id' => $user->id,
                'points'  => -$reward->points_cost,
                'type'    => 'redeem',
                'note'    => "Tukar poin: {$reward->name}",
            ]);

            return PointRedemption::create([
                'user_id'         => $user->id,
                'point_reward_id' => $reward->id,
                'reward_name'     => $reward->name,
                'points'          => $reward->points_cost,
            ]);
        });
    }

    /**
     * Ubah status penukaran. Penolakan mengembalikan poin dan stok, sekali saja.
     * Penukaran yang dibuat sebelum reset terakhir hanya dikembalikan stoknya, supaya
     * poin periode lama tidak masuk ke saldo periode baru.
     * Mengembalikan true kalau poin sengaja tidak dikembalikan karena reset.
     */
    public function updateRedemption(PointRedemption $redemption, string $status, ?string $note): bool
    {
        return DB::transaction(function () use ($redemption, $status, $note) {
            $redemption = PointRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();

            if ($redemption->status === 'rejected' && $status !== 'rejected') {
                throw ValidationException::withMessages(['status' => 'Penukaran yang sudah ditolak tidak bisa dibuka lagi.']);
            }

            $skipped = false;
            if ($status === 'rejected' && $redemption->status !== 'rejected') {
                $lastReset = StoreSetting::get('point_last_reset_at');
                $skipped   = $lastReset && $redemption->created_at->lt(Carbon::parse($lastReset));

                if (! $skipped) {
                    UserPoint::create([
                        'user_id' => $redemption->user_id,
                        'points'  => $redemption->points,
                        'type'    => 'adjustment',
                        'note'    => "Poin dikembalikan: penukaran {$redemption->reward_name} ditolak",
                    ]);
                }
                PointReward::whereKey($redemption->point_reward_id)->whereNotNull('stock')->increment('stock');
            }

            $redemption->update(['status' => $status, 'admin_note' => $note]);

            return $skipped;
        });
    }

    /**
     * Reset berkala: kalau tanggal reset sudah tiba, saldo setiap member dinolkan lewat
     * baris riwayat (bukan dihapus), lalu tanggal reset digeser satu periode.
     * Mengembalikan jumlah member yang direset, atau null kalau belum waktunya.
     */
    public function resetIfDue(?CarbonInterface $today = null): ?int
    {
        $today = Carbon::parse($today ?? now())->startOfDay();
        $next  = StoreSetting::get('point_reset_date');

        if (! filter_var(StoreSetting::get('point_reset_enabled', '0'), FILTER_VALIDATE_BOOLEAN) || ! $next) {
            return null;
        }
        $next = Carbon::parse($next)->startOfDay();
        if ($today->lt($next)) {
            return null;
        }

        $months = max(1, (int) StoreSetting::get('point_reset_interval_months', 12));

        $count = DB::transaction(function () use ($next) {
            $balances = UserPoint::select('user_id', DB::raw('SUM(points) as balance'))
                ->groupBy('user_id')
                ->having('balance', '>', 0)
                ->lockForUpdate()
                ->get();

            foreach ($balances as $row) {
                UserPoint::create([
                    'user_id' => $row->user_id,
                    'points'  => -(int) $row->balance,
                    'type'    => 'adjustment',
                    'note'    => 'Poin direset (periode berakhir ' . $next->locale('id')->translatedFormat('d F Y') . ')',
                ]);
            }

            return $balances->count();
        });

        // Geser ke tanggal reset berikutnya yang masih di depan, supaya server yang mati lama tidak mereset berkali-kali.
        while ($next->lte($today)) {
            $next->addMonthsNoOverflow($months);
        }
        StoreSetting::set('point_reset_date', $next->toDateString());
        StoreSetting::set('point_last_reset_at', now()->toDateTimeString());

        return $count;
    }

    /**
     * Status check-in member untuk ditampilkan: sudah check-in hari ini atau belum,
     * hari ke berapa berturut-turut, dan berapa poin check-in berikutnya.
     */
    public function checkinStatus(string $userId): array
    {
        $today  = now()->startOfDay();
        $last   = PointCheckin::where('user_id', $userId)->latest('checked_on')->first();
        $doneToday = $last?->checked_on->isSameDay($today) ?? false;

        // Streak masih hidup kalau check-in terakhir hari ini atau kemarin.
        $streak = $last && $last->checked_on->gte($today->copy()->subDay()) ? $last->streak : 0;

        // Posisi di siklus 7 hari. Siklus yang selesai kemarin tampil kosong lagi hari ini.
        $cycleDay = $streak % self::CHECKIN_CYCLE;
        if ($cycleDay === 0 && $streak > 0 && $doneToday) {
            $cycleDay = self::CHECKIN_CYCLE;
        }

        return [
            'enabled'       => $this->checkinEnabled(),
            'checked_today' => $doneToday,
            'streak'        => $streak,
            'cycle_day'     => $cycleDay,
            'cycle'         => self::CHECKIN_CYCLE,
            'next_points'   => $this->checkinPoints($streak + 1),
            'days'          => $this->checkinDayPoints(),
        ];
    }

    /**
     * Check-in harian. Baris user dikunci, dan unique (user_id, checked_on) menjaga
     * supaya dua klik bersamaan tidak memberi poin dua kali.
     */
    public function checkIn(User $user): PointCheckin
    {
        if (! $this->checkinEnabled()) {
            throw ValidationException::withMessages(['checkin' => 'Check-in harian sedang tidak aktif.']);
        }

        return DB::transaction(function () use ($user) {
            User::whereKey($user->id)->lockForUpdate()->first();

            $today = now()->startOfDay();
            $last  = PointCheckin::where('user_id', $user->id)->latest('checked_on')->first();

            if ($last?->checked_on->isSameDay($today)) {
                throw ValidationException::withMessages(['checkin' => 'Kamu sudah check-in hari ini. Kembali lagi besok.']);
            }

            $streak = $last?->checked_on->isSameDay($today->copy()->subDay()) ? $last->streak + 1 : 1;
            $points = $this->checkinPoints($streak);

            UserPoint::create([
                'user_id' => $user->id,
                'points'  => $points,
                'type'    => 'earn',
                'note'    => "Check-in harian hari ke-{$streak}",
            ]);

            return PointCheckin::create([
                'user_id'    => $user->id,
                'checked_on' => $today->toDateString(),
                'streak'     => $streak,
                'points'     => $points,
            ]);
        });
    }

    /**
     * Poin hari 1 sampai 7 dalam satu siklus, diatur admin per hari.
     * Kalau belum pernah disimpan, diturunkan dari setelan lama: poin harian, plus bonus di hari ke-7.
     */
    public function checkinDayPoints(): array
    {
        $saved = json_decode((string) StoreSetting::get('point_checkin_day_points'), true);
        if (is_array($saved) && count($saved) === self::CHECKIN_CYCLE) {
            return array_map(fn ($p) => max(0, (int) $p), array_values($saved));
        }

        $daily = max(0, (int) StoreSetting::get('point_checkin_points', self::DEFAULT_CHECKIN_POINTS));
        $bonus = max(0, (int) StoreSetting::get('point_checkin_streak_bonus', self::DEFAULT_CHECKIN_BONUS));

        return [...array_fill(0, self::CHECKIN_CYCLE - 1, $daily), $daily + $bonus];
    }

    /** Poin untuk check-in hari ke-$streak berturut-turut; hari ke-8 kembali memakai poin hari 1. */
    private function checkinPoints(int $streak): int
    {
        return $streak > 0 ? $this->checkinDayPoints()[($streak - 1) % self::CHECKIN_CYCLE] : 0;
    }

    /** Role yang boleh memakai fitur poin & reward, diatur admin di Promo & Poin. */
    public function roles(): array
    {
        $saved = json_decode((string) StoreSetting::get('point_roles'), true);

        return is_array($saved) ? $saved : self::DEFAULT_ROLES;
    }

    public function eligible(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole($this->roles());
    }

    private function checkinEnabled(): bool
    {
        return filter_var(StoreSetting::get('point_checkin_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
    }

    private function enabled(string $key): bool
    {
        return filter_var(StoreSetting::get($key, '1'), FILTER_VALIDATE_BOOLEAN);
    }
}
